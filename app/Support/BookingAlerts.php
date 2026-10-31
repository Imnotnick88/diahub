<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\User;

/** The booking bell in the top bar (FR13). */
class BookingAlerts
{
    /**
     * Counts already worked out during this request, keyed by account.
     *
     * @var array<int, array{tutor:int, student:int, cancelled:int}>
     */
    private static array $memo = [];

    /** How many requests are waiting for this tutor to answer. */
    public static function awaitingTutor(?User $user): int
    {
        return self::countsFor($user)['tutor'];
    }

    /** How many cancellations this tutor has not looked at yet. */
    public static function cancelledForTutor(?User $user): int
    {
        return self::countsFor($user)['cancelled'];
    }

    /** How many answers this student has not looked at yet. */
    public static function unseenByStudent(?User $user): int
    {
        return self::countsFor($user)['student'];
    }

    /** What the bell shows. */
    public static function totalFor(?User $user): int
    {
        $counts = self::countsFor($user);

        return $counts['tutor'] + $counts['student'] + $counts['cancelled'];
    }

    /** Whether this person has the bell turned on in My profile. */
    public static function showsBell(?User $user): bool
    {
        return $user !== null && (bool) ($user->notify_bell ?? true);
    }

    /** Where the bell goes. */
    public static function destinationFor(?User $user): string
    {
        return self::awaitingTutor($user) + self::cancelledForTutor($user) > 0
            ? route('bookings.index', ['view' => 'requests'])
            : route('bookings.index');
    }

    /** Clears the cached counts so the next count is fresh. */
    public static function forget(?User $user = null): void
    {
        if ($user === null) {
            self::$memo = [];

            return;
        }

        unset(self::$memo[$user->id]);
    }

    /** @return array{tutor:int, student:int, cancelled:int} */
    private static function countsFor(?User $user): array
    {
        if ($user === null) {
            return ['tutor' => 0, 'student' => 0, 'cancelled' => 0];
        }

        if (isset(self::$memo[$user->id])) {
            return self::$memo[$user->id];
        }

        // The bell is on every page, so a failure here must not break the layout.
        try {
            $counts = [
                'tutor' => Booking::query()->where('tutor_id', $user->id)->pending()->count(),
                'student' => Booking::query()->where('student_id', $user->id)->unseenByStudent()->count(),
                'cancelled' => Booking::query()->where('tutor_id', $user->id)->cancelledUnseenByTutor()->count(),
            ];
        } catch (\Throwable) {
            $counts = ['tutor' => 0, 'student' => 0, 'cancelled' => 0];
        }

        return self::$memo[$user->id] = $counts;
    }
}
