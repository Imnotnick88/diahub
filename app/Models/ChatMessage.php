<?php

namespace App\Models;

use App\Support\AssistantMarkdown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;

/**
 * One turn of a conversation (FR16).
 *
 * @property int         $id
 * @property int         $conversation_id
 * @property string      $role
 * @property string      $content
 * @property int|null    $latency_ms
 * @property string|null $model
 */
class ChatMessage extends Model
{
    public const ROLE_USER = 'user';
    public const ROLE_ASSISTANT = 'assistant';

    /** @var list<string> */
    protected $fillable = ['conversation_id', 'role', 'content', 'latency_ms', 'model'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['latency_ms' => 'integer'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function isFromUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function isFromAssistant(): bool
    {
        return $this->role === self::ROLE_ASSISTANT;
    }

    /** The assistant's answer as HTML. */
    public function getRenderedAttribute(): HtmlString
    {
        return AssistantMarkdown::render($this->content);
    }

    /** How long the answer took, written for a person, e.g. "1.8s". */
    public function getLatencyLabelAttribute(): ?string
    {
        if ($this->latency_ms === null) {
            return null;
        }

        return $this->latency_ms < 1000
            ? $this->latency_ms.'ms'
            : number_format($this->latency_ms / 1000, 1).'s';
    }
}
