<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One thread of conversation with the AI Chatbot (FR16).
 *
 * @property int         $id
 * @property int         $user_id
 * @property string|null $title
 */
class ChatConversation extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'title', 'last_message_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Turns in the order they were said. */
    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id')->orderBy('id');
    }

    // Scopes

    /** Limits the query to one person's conversations. */
    public function scopeOwnedBy(Builder $query, ?User $user): Builder
    {
        return $query->where('user_id', $user?->id ?? 0);
    }

    public function scopeRecentFirst(Builder $query): Builder
    {
        return $query->orderByDesc('last_message_at')->orderByDesc('id');
    }

    // Helpers

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }

    /** A short title taken from the opening question. */
    public static function titleFrom(string $question): string
    {
        $title = trim(preg_replace('/\s+/', ' ', $question) ?? $question);

        return $title === ''
            ? 'New conversation'
            : Str::limit($title, 70);
    }

    public function getDisplayTitleAttribute(): string
    {
        return filled($this->title) ? $this->title : 'New conversation';
    }

    /**
     * The thread in the shape GeminiService wants.
     *
     * @return list<array{role:string, content:string}>
     */
    public function toHistory(): array
    {
        return $this->messages
            ->map(fn (ChatMessage $message): array => [
                'role' => $message->role,
                'content' => $message->content,
            ])
            ->all();
    }

    /** Mean reply time in milliseconds, or null if nothing has been answered. */
    public function averageLatencyMs(): ?int
    {
        $average = $this->messages()
            ->where('role', 'assistant')
            ->whereNotNull('latency_ms')
            ->avg('latency_ms');

        return $average === null ? null : (int) round((float) $average);
    }
}
