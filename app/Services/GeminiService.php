<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** The only thing in DiaHub that talks to Google Gemini (FR14, FR15). */
class GeminiService
{
    /** Whether a key has been configured at all. */
    public function isConfigured(): bool
    {
        return filled(config('gemini.api_key'));
    }

    public function model(): string
    {
        return (string) config('gemini.model');
    }

    /**
     * Ask a question, with the earlier turns of the conversation for context.
     *
     * @param  list<array{role:string, content:string}>  $history
     * @return array{text:string, latency_ms:int, model:string}
     * @throws GeminiException
     */
    public function ask(string $question, array $history = []): array
    {
        return $this->run([
            // FR15: the scope rule is sent with every request.
            'systemInstruction' => [
                'parts' => [['text' => trim((string) config('gemini.system_instruction'))]],
            ],
            'contents' => $this->buildContents($question, $history),
            'generationConfig' => config('gemini.generation'),
        ]);
    }

    /**
     * One instruction, one prompt, no conversation (FR18).
     *
     * @param  array<string, mixed>  $generation
     * @return array{text:string, latency_ms:int, model:string}
     * @throws GeminiException
     */
    public function complete(string $prompt, string $instruction, array $generation = [], ?int $budgetSeconds = null): array
    {
        return $this->run([
            'systemInstruction' => [
                'parts' => [['text' => trim($instruction)]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => array_replace(
                (array) config('gemini.generation'),
                $generation
            ),
        ], $budgetSeconds);
    }

    /**
     * Send one prepared payload, retrying and falling back as configured.
     *
     * @param  array<string, mixed>  $payload
     * @return array{text:string, latency_ms:int, model:string}
     * @throws GeminiException
     */
    private function run(array $payload, ?int $budgetSeconds = null): array
    {
        if (! $this->isConfigured()) {
            throw GeminiException::notConfigured();
        }

        // Timed across all retries, as that is the wait the user sees (NFR02).
        $startedAt = microtime(true);

        $attempts = max(1, (int) config('gemini.attempts'));
        $lastFailure = null;
        $timedOut = false;
        $budget = max(5, $budgetSeconds ?? (int) config('gemini.total_seconds'));

        // Less thinking means a much quicker answer.
        $level = trim((string) config('gemini.thinking_level'));

        if ($level !== '') {
            $payload['generationConfig']['thinkingConfig'] = ['thinkingLevel' => $level];
        }

        foreach ($this->models() as $model) {
            // Stop before the person waiting gives up.
            if (microtime(true) - $startedAt > $budget) {
                break;
            }

            for ($attempt = 1; $attempt <= $attempts; $attempt++) {
                $response = $this->send($model, $payload, $this->timeLeft($startedAt, $budget));

                // Too slow to answer: another model may be quicker.
                if ($response === null) {
                    $timedOut = true;

                    break;
                }

                $status = $response->status();

                // A model that does not accept the thinking setting is asked again without it.
                if ($status === 400 && isset($payload['generationConfig']['thinkingConfig'])
                    && str_contains(strtolower((string) data_get($response->json(), 'error.message')), 'think')) {
                    Log::info('Gemini refused the thinking setting, asking without it.', ['model' => $model]);
                    unset($payload['generationConfig']['thinkingConfig']);
                    $response = $this->send($model, $payload, $this->timeLeft($startedAt, $budget));

                    if ($response === null) {
                        $timedOut = true;

                        break;
                    }

                    $status = $response->status();
                }

                if ($response->successful()) {
                    return [
                        'text' => $this->extractText($response->json()),
                        'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                        // The model that actually answered.
                        'model' => $model,
                    ];
                }

                $lastFailure = [$status, $response->json()];

                // Key or request errors fail the same on every model, so stop retrying.
                if (! $this->isWorthRetrying($status) && ! $this->isModelUnavailable($status)) {
                    $this->throwForFailedResponse($status, $response->json());
                }

                if ($this->isWorthRetrying($status) && $attempt < $attempts) {
                    Log::info('Gemini busy, retrying.', ['model' => $model, 'status' => $status, 'attempt' => $attempt]);
                    usleep((int) config('gemini.retry_delay_ms') * 1000 * $attempt);

                    continue;
                }

                // This model is not going to answer. Try the next one.
                break;
            }

            Log::info('Gemini falling back to another model.', ['exhausted' => $model]);
        }

        if ($lastFailure === null && $timedOut) {
            throw new GeminiException(
                'Gemini did not answer within the time allowed on any model.',
                'The AI took too long to answer. Please try again in a moment.'
            );
        }

        [$status, $body] = $lastFailure ?? [503, null];

        $this->throwForFailedResponse($status, $body);
    }

    /**
     * The models to try, in order.
     *
     * @return list<string>
     */
    public function models(): array
    {
        $fallbacks = array_filter(array_map(
            'trim',
            explode(',', (string) config('gemini.fallback_models'))
        ));

        return array_values(array_unique([$this->model(), ...$fallbacks]));
    }

    /**
     * One request to one model.
     *
     * @param  array<string, mixed>  $payload
     * @return Response|null  null when the model was reached but too slow to answer
     * @throws GeminiException  when the service cannot be reached at all.
     */
    private function send(string $model, array $payload, ?int $timeout = null): ?Response
    {
        $url = rtrim((string) config('gemini.endpoint'), '/')
            .'/models/'.$model.':generateContent';

        try {
            return Http::withHeaders([
                    // The key is sent in a header so it never appears in logs.
                    'x-goog-api-key' => (string) config('gemini.api_key'),
                    'Content-Type' => 'application/json',
                ])
                ->connectTimeout((int) config('gemini.connect_timeout'))
                ->timeout($timeout ?? (int) config('gemini.timeout'))
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            // cURL error 28 is a timeout: the model was reached but answered too slowly.
            if (str_contains($e->getMessage(), 'cURL error 28')) {
                Log::warning('Gemini was too slow to answer, trying the next model.', [
                    'model' => $model,
                    'error' => $e->getMessage(),
                ]);

                return null;
            }

            Log::warning('Gemini could not be reached.', ['error' => $e->getMessage()]);

            throw new GeminiException(
                'Connection to Gemini failed: '.$e->getMessage(),
                'The assistant could not be reached. Please check your internet connection and try again.'
            );
        }
    }

    /** Seconds this request may still wait, never more than the configured timeout. */
    private function timeLeft(float $startedAt, int $budget): int
    {
        $left = (int) floor($budget - (microtime(true) - $startedAt));

        return max(5, min((int) config('gemini.timeout'), $left));
    }

    /** A temporary error worth retrying. */
    private function isWorthRetrying(int $status): bool
    {
        // 429 is the rate limit, 503 is high demand, 500 and 502 are server faults.
        return in_array($status, [429, 500, 502, 503, 504], true);
    }

    /** This model cannot serve the request, but another one might. */
    private function isModelUnavailable(int $status): bool
    {
        return in_array($status, [404], true);
    }

    // Building the request

    /**
     * The conversation as Gemini expects it: oldest first, alternating, with the new
     * question last.
     *
     * @param  list<array{role:string, content:string}>  $history
     * @return list<array{role:string, parts:list<array{text:string}>}>
     */
    private function buildContents(string $question, array $history): array
    {
        $limit = max(0, (int) config('gemini.history_limit'));
        $recent = $limit > 0 ? array_slice($history, -$limit) : [];

        $contents = [];

        foreach ($recent as $turn) {
            $text = trim((string) ($turn['content'] ?? ''));

            if ($text === '') {
                continue;
            }

            $contents[] = [
                // Gemini uses 'user' and 'model'; DiaHub stores 'user' and 'assistant'.
                'role' => ($turn['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => trim($question)]],
        ];

        return $contents;
    }

    // Reading the reply

    /**
     * Pull the answer out of the response, or explain why there is none.
     *
     * @param  array<string, mixed>|null  $body
     * @throws GeminiException
     */
    private function extractText(?array $body): string
    {
        // A prompt refused outright carries no candidates at all.
        $blockReason = data_get($body, 'promptFeedback.blockReason');

        if (filled($blockReason)) {
            throw new GeminiException(
                'Gemini blocked the prompt: '.$blockReason,
                'That question could not be answered. Please try rewording it.'
            );
        }

        $text = data_get($body, 'candidates.0.content.parts.0.text');

        if (filled($text)) {
            return trim((string) $text);
        }

        // A cut-off answer reports its real reason, not a generic failure.
        $finishReason = data_get($body, 'candidates.0.finishReason');

        $userMessage = match ($finishReason) {
            'SAFETY' => 'That question could not be answered. Please try asking it a different way.',
            'MAX_TOKENS' => 'The answer was longer than the assistant is allowed to produce. Please ask something narrower.',
            'RECITATION' => 'The assistant stopped because the answer was reproducing a source too closely. Please try rewording the question.',
            default => 'The assistant returned an empty answer. Please try again.',
        };

        Log::warning('Gemini returned no usable text.', [
            'finishReason' => $finishReason,
            'body' => $body,
        ]);

        throw new GeminiException(
            'Gemini returned no text. finishReason: '.var_export($finishReason, true),
            $userMessage
        );
    }

    /**
     * Turn an HTTP failure into something the user can act on.
     *
     * @param  array<string, mixed>|null  $body
     * @throws GeminiException
     */
    private function throwForFailedResponse(int $status, ?array $body): void
    {
        $detail = (string) (data_get($body, 'error.message') ?? 'no detail given');

        Log::warning('Gemini request failed.', ['status' => $status, 'error' => $detail]);

        $userMessage = match (true) {
            $status === 400 => 'The assistant rejected that request. If this keeps happening, the API key may be wrong.',
            $status === 401, $status === 403 => 'The assistant is not configured correctly. An administrator should check the Gemini API key.',
            $status === 404 => 'The configured Gemini model is not available. An administrator should check GEMINI_MODEL in the environment file.',
            $status === 429 => 'The assistant is being asked too many questions at the moment. Please wait a minute and try again.',
            $status >= 500 => 'Every available model is busy at the moment. Please try again in a minute.',
            default => 'The assistant could not answer just now. Please try again.',
        };

        throw new GeminiException(
            'Gemini responded with HTTP '.$status.': '.$detail,
            $userMessage
        );
    }
}
