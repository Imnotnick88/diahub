<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An application to become a tutor.
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $status
 * @property string      $evidence_path
 * @property string      $evidence_name
 * @property string      $evidence_mime
 * @property int         $evidence_size
 * @property string|null $organisation
 * @property string      $statement
 * @property int|null    $reviewed_by
 * @property string|null $review_note
 */
class TutorApplication extends Model
{
    /** @var list<string> */
    public const STATUSES = ['pending', 'approved', 'rejected'];

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'status',
        'evidence_path',
        'evidence_name',
        'evidence_mime',
        'evidence_size',
        'organisation',
        'statement',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /**
     * Hide the internal storage path.
     *
     * @var list<string>
     */
    protected $hidden = ['evidence_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'evidence_size' => 'integer',
        ];
    }

    // Relationships

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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

    public function wasRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /** Whether this account may download the evidence file (applicant or admin). */
    public function isVisibleTo(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->isAdmin() || $user->id === $this->user_id;
    }

    /** A readable file size, e.g. "1.4 MB". */
    public function getEvidenceSizeLabelAttribute(): string
    {
        $bytes = $this->evidence_size;

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024).' KB';
        }

        return round($bytes / (1024 * 1024), 1).' MB';
    }
}
