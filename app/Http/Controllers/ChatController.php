<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\GeminiException;
use App\Services\GeminiService;
use App\Support\AssistantMarkdown;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The AI Chatbot module (FR14 to FR16). */
class ChatController extends Controller
{
    public function __construct(private readonly GeminiService $gemini)
    {
    }

    /** The chat page, showing the most recent conversation. */
    public function index(): View
    {
        $conversation = ChatConversation::query()
            ->ownedBy(Auth::user())
            ->recentFirst()
            ->first();

        return $this->page($conversation);
    }

    /** Begin a fresh thread. */
    public function create(): View
    {
        return $this->page(null);
    }

    /** Reopen a saved conversation. */
    public function show(ChatConversation $conversation): View
    {
        abort_unless($conversation->isOwnedBy(Auth::user()), 404);

        return $this->page($conversation);
    }

    /** Ask a question (FR14). */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:2000'],
            'conversation_id' => ['nullable', 'integer'],
        ], [
            'question.required' => 'Please type a question first.',
            'question.max' => 'That question is too long. Please shorten it to 2000 characters or fewer.',
        ]);

        $user = Auth::user();
        $question = trim($validated['question']);

        $conversation = $this->conversationFor($user, $validated['conversation_id'] ?? null);

        // Load the thread before saving the new question, so it is not sent twice.
        $history = $conversation?->toHistory() ?? [];

        try {
            $answer = $this->gemini->ask($question, $history);
        } catch (GeminiException $e) {
            // Nothing is saved if no answer arrived.
            return $this->failure($request, $e);
        }

        // Create the conversation only once there is an answer.
        $conversation ??= ChatConversation::create([
            'user_id' => $user->id,
            'title' => ChatConversation::titleFrom($question),
        ]);

        [$asked, $replied] = DB::transaction(function () use ($conversation, $question, $answer) {
            $asked = $conversation->messages()->create([
                'role' => ChatMessage::ROLE_USER,
                'content' => $question,
            ]);

            $replied = $conversation->messages()->create([
                'role' => ChatMessage::ROLE_ASSISTANT,
                'content' => $answer['text'],
                'latency_ms' => $answer['latency_ms'],
                'model' => $answer['model'],
            ]);

            $conversation->forceFill(['last_message_at' => now()])->save();

            return [$asked, $replied];
        });

        if ($request->wantsJson()) {
            return response()->json([
                'conversation_id' => $conversation->id,
                'conversation_title' => $conversation->display_title,
                'question' => $asked->content,
                'answer_html' => (string) AssistantMarkdown::render($replied->content),
                'latency_label' => $replied->latency_label,
                'model' => $replied->model,
            ]);
        }

        return redirect()->route('chat.show', $conversation);
    }

    /** Delete a conversation and everything in it. */
    public function destroy(ChatConversation $conversation): RedirectResponse
    {
        abort_unless($conversation->isOwnedBy(Auth::user()), 404);

        $conversation->delete();

        return redirect()
            ->route('chat.index')
            ->with('status', 'Conversation deleted.');
    }

    // Helpers

    /** Render the page around a conversation, or around none. */
    private function page(?ChatConversation $conversation): View
    {
        $conversation?->load('messages');

        return view('chat.index', [
            'conversation' => $conversation,
            'messages' => $conversation?->messages ?? collect(),
            'conversations' => ChatConversation::query()
                ->ownedBy(Auth::user())
                ->recentFirst()
                ->take(15)
                ->get(),
            'configured' => $this->gemini->isConfigured(),
            'model' => $this->gemini->model(),
            'averageLatencyMs' => $conversation?->averageLatencyMs(),
            'suggestions' => [
                'How do I fix a slipping axle?',
                "What's a good beginner diabolo?",
                'Rules for freestyle competitions?',
            ],
        ]);
    }

    /** The member's existing conversation, or null to start a new one. */
    private function conversationFor(mixed $user, ?int $id): ?ChatConversation
    {
        if ($id === null) {
            return null;
        }

        return ChatConversation::query()
            ->ownedBy($user)
            ->whereKey($id)
            ->first();
    }

    /** Report a failure in whichever way the request asked for. */
    private function failure(Request $request, GeminiException $e): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $e->userMessage()], 503);
        }

        return back()
            ->withInput()
            ->withErrors(['question' => $e->userMessage()]);
    }
}
