<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tutor's request to add, change or remove a tutorial (FR29/FR30).
 *
 * @property int         $id
 * @property string      $type
 * @property int|null    $tutorial_id
 * @property int         $requested_by
 * @property array|null  $payload
 * @property string|null $reason
 * @property string      $status
 * @property int|null    $reviewed_by
 * @property string|null $review_note
 */
class TutorialChangeRequest extends Model
{
    /** @var list<string> */
    public const TYPES = ['create', 'update', 'delete'];

    /** @var list<string> */
    public const STATUSES = ['pending', 'approved', 'rejected'];

    /**
     * Fields a tutor may propose.
     *
     * @var list<string>
     */
    public const EDITABLE_FIELDS = [
        'title',
        'description',
        'skill_level',
        'video_url',
        'duration',
    ];

    /** @var list<string> */
    protected $fillable = [
        'type',
        'tutorial_id',
        'requested_by',
        'payload',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    // Relationships

    public function tutorial(): BelongsTo
    {
        return $this->belongsTo(Tutorial::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Scopes

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeReviewed(Builder $query): Builder
    {
        return $query->whereIn('status', ['approved', 'rejected']);
    }

    // Helpers

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** The title this request is about, even if the tutorial no longer exists. */
    public function getSubjectTitleAttribute(): string
    {
        if (filled($this->payload['title'] ?? null)) {
            return $this->payload['title'];
        }

        if (filled($this->tutorial?->title)) {
            return $this->tutorial->title;
        }

        // Fall back to the video link the tutor gave.
        if (filled($this->payload['video_url'] ?? null)) {
            return $this->payload['video_url'];
        }

        return 'Untitled tutorial';
    }

    /** A readable label for the action, e.g. "Add", "Edit", "Remove". */
    public function getActionLabelAttribute(): string
    {
        return match ($this->type) {
            'create' => 'Add',
            'update' => 'Edit',
            'delete' => 'Remove',
            default => ucfirst($this->type),
        };
    }

    /**
     * Only the fields a tutor is allowed to propose.
     *
     * @return array<string, mixed>
     */
    public function applicablePayload(): array
    {
        return array_intersect_key(
            $this->payload ?? [],
            array_flip(self::EDITABLE_FIELDS)
        );
    }

    /**
     * Each changed field with its current and proposed value.
     *
     * @return array<int, array{field: string, from: mixed, to: mixed}>
     */
    public function differences(): array
    {
        $tutorial = $this->tutorial;
        $rows = [];

        foreach ($this->applicablePayload() as $field => $proposed) {
            $current = $tutorial?->{$field};

            if ((string) $current === (string) $proposed) {
                continue;
            }

            $rows[] = [
                'field' => $field,
                'from' => $current,
                'to' => $proposed,
            ];
        }

        return $rows;
    }
}
