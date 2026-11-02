<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Times a tiny request to each configured Gemini model, to show where a slow answer comes from. */
class GeminiCheck extends Command
{
    protected $signature = 'diahub:gemini-check {--timeout=60 : Seconds to wait for each model}';

    protected $description = 'Check which Gemini models answer, and how quickly';

    public function handle(): int
    {
        $key = (string) config('gemini.api_key');

        if ($key === '') {
            $this->error('GEMINI_API_KEY is not set in your .env file.');

            return self::FAILURE;
        }

        $models = array_values(array_unique(array_filter(array_map('trim', array_merge(
            [(string) config('gemini.model')],
            explode(',', (string) config('gemini.fallback_models'))
        )))));

        $level = trim((string) config('gemini.thinking_level'));
        $timeout = max(5, (int) $this->option('timeout'));
        $endpoint = rtrim((string) config('gemini.endpoint'), '/');

        $this->newLine();
        $this->line('Asking each model to reply "OK" (thinking: '.($level ?: 'model default').', waiting up to '.$timeout.'s each)...');
        $this->newLine();

        $rows = [];

        foreach ($models as $model) {
            $payload = [
                'contents' => [['role' => 'user', 'parts' => [['text' => 'Reply with the single word OK.']]]],
                'generationConfig' => array_filter([
                    'maxOutputTokens' => 50,
                    'thinkingConfig' => $level !== '' ? ['thinkingLevel' => $level] : null,
                ]),
            ];

            $started = microtime(true);

            try {
                $response = Http::withHeaders(['x-goog-api-key' => $key])
                    ->connectTimeout(10)
                    ->timeout($timeout)
                    ->post($endpoint.'/models/'.$model.':generateContent', $payload);

                $seconds = round(microtime(true) - $started, 1);
                $result = $response->successful()
                    ? 'answered: '.trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', '(no text)'))
                    : 'HTTP '.$response->status().': '.mb_substr((string) data_get($response->json(), 'error.message', 'no detail'), 0, 90);
            } catch (Throwable $e) {
                $seconds = round(microtime(true) - $started, 1);
                $result = str_contains($e->getMessage(), 'cURL error 28')
                    ? 'no answer within '.$timeout.'s'
                    : 'could not connect: '.mb_substr($e->getMessage(), 0, 90);
            }

            $rows[] = [$model, $seconds.'s', $result];
        }

        $this->table(['Model', 'Time', 'Result'], $rows);

        $this->newLine();
        $this->line('What it means:');
        $this->line('  - All answer within a few seconds: Gemini is fine; try the colour recommendation again.');
        $this->line('  - Some answer, some do not: put the quick one first in GEMINI_MODEL in .env.');
        $this->line('  - None answer: Gemini is overloaded or blocked on this network (try a phone hotspot).');
        $this->line('  - HTTP 400 or 403: the API key or model name is wrong.');
        $this->newLine();

        return self::SUCCESS;
    }
}
