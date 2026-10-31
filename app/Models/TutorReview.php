<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's rating of a finished lesson.
 *
 * @property int         $id
 * @property int         $booking_id
 * @property int         $tutor_id
 * @property int         $student_id
 * @property int         $rating
 * @property string|null $comment
 * @property bool        $is_anonymous
 */
class TutorReview extends Model
{
    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    /** @var list<string> */
    protected $fillable = [
        'booking_id',
        'tutor_id',
        'student_id',
        'rating',
        'comment',
        'is_anonymous',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_anonymous' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** The name shown with the review, which hides the student when anonymous. */
    public function authorNameFor(?User $viewer): string
    {
        if (! $this->is_anonymous) {
            return $this->student?->name ?? 'A student';
        }

        // Administrators still see who wrote it, so abuse can be dealt with.
        if ($viewer?->isAdmin()) {
            return 'Anonymous ('.($this->student?->name ?? 'unknown').')';
        }

        return 'Anonymous student';
    }

    /** The student who wrote it, or an administrator, may remove it. */
    public function isRemovableBy(?User $user): bool
    {
        return $user !== null && ($user->id === $this->student_id || $user->isAdmin());
    }
}
