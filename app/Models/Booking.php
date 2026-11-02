<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A request for one session (FR12, FR13).
 *
 * @property int         $id
 * @property int         $availability_id
 * @property int         $student_id
 * @property int         $tutor_id
 * @property string      $status
 * @property string      $mode
 * @property string|null $message
 * @property int|null    $held_slot
 * @property Carbon|null $reviewed_at
 * @property string|null $response_note
 * @property Carbon|null $student_seen_at
 * @property Carbon|null $tutor_seen_at
 * @property Carbon|null $reminder_sent_at
 */
class Booking extends Model
{
    /** @var list<string> */
    public const STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    /**
     * The states in which a booking still holds its slot.
     *
     * @var list<string>
     */
    public const LIVE_STATUSES = ['pending', 'approved'];

    /** @var list<string> */
    protected $fillable = [
        'availability_id',
        'student_id',
        'tutor_id',
        'status',
        'mode',
        'party_size',
        'message',
        'held_slot',
        'reviewed_at',
        'response_note',
        'student_seen_at',
        'tutor_seen_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'party_size' => 'integer',
            'reviewed_at' => 'datetime',
            'student_seen_at' => 'datetime',
            'tutor_seen_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    // Relationships

    public function availability(): BelongsTo
    {
        return $this->belongsTo(Availability::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    /** The student's rating of this lesson, once it has been given. */
    public function review(): HasOne
    {
        return $this->hasOne(TutorReview::class);
    }

    // Query scopes

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    /** Still holding a slot: awaiting an answer, or confirmed. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', self::LIVE_STATUSES);
    }

    public function scopeAnswered(Builder $query): Builder
    {
        return $query->whereNotNull('reviewed_at');
    }

    /** Decisions the student has not seen yet (FR13). */
    public function scopeUnseenByStudent(Builder $query): Builder
    {
        return $query->whereNotNull('reviewed_at')->whereNull('student_seen_at');
    }

    /** Cancellations the tutor has not seen yet. */
    public function scopeCancelledUnseenByTutor(Builder $query): Builder
    {
        return $query->where('status', 'cancelled')->whereNull('tutor_seen_at');
    }

    // State

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /** Whether this booking is still holding its slot. */
    public function isLive(): bool
    {
        return in_array($this->status, self::LIVE_STATUSES, true);
    }

    public function belongsToStudent(?User $user): bool
    {
        return $user !== null && $user->id === $this->student_id;
    }

    public function belongsToTutor(?User $user): bool
    {
        return $user !== null && $user->id === $this->tutor_id;
    }

    /** Who may look at this booking: the two people in it, and nobody else. */
    public function isVisibleTo(?User $user): bool
    {
        return $this->belongsToStudent($user)
            || $this->belongsToTutor($user)
            || ($user !== null && $user->isAdmin());
    }

    /** Whether the student may still call this off. */
    public function isCancellableBy(?User $user): bool
    {
        if (! $this->belongsToStudent($user) || ! $this->isLive()) {
            return false;
        }

        return $this->availability === null || ! $this->availability->hasPassed();
    }

    /** Only the student of a confirmed lesson that has finished may rate it. */
    public function isReviewableBy(?User $user): bool
    {
        return $this->belongsToStudent($user)
            && $this->isApproved()
            && $this->availability !== null
            && $this->availability->ends_at->isPast();
    }

    // Display

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'Confirmed',
            'rejected' => 'Declined',
            'cancelled' => 'Called off',
            default => 'Awaiting the tutor',
        };
    }

    /** "1 person" or "3 people". */
    public function getPartyLabelAttribute(): string
    {
        $size = max(1, (int) $this->party_size);

        return $size.' '.($size === 1 ? 'person' : 'people');
    }

    public function getModeLabelAttribute(): string
    {
        return TutorProfile::labelForMode($this->mode);
    }

    /** When the session is, read from the slot. */
    public function getWhenLabelAttribute(): string
    {
        return $this->availability?->when_label ?? 'Slot withdrawn';
    }
}
