<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Finds accounts an administrator may want to look at (FR29). */
class SuspicionScanner
{
    /** How many suspicious things put an account on the list. */
    public const REVIEW_AT = 2;

    /** Records logged in 24 hours above which it counts as a burst. */
    public const RECORD_BURST = 5;

    /** How many times the best approved count a claim must be to count. */
    public const CLAIM_FACTOR = 3;

    /** The smallest best count that claims are compared against. */
    public const CLAIM_FLOOR = 10;

    /** Cancelled bookings from which each one counts. */
    public const CANCEL_LIMIT = 3;

    /** @var array<int, list<array{count:int, text:string}>> */
    private array $found = [];

    /**
     * Every account to review, the one with the most suspicious things first.
     *
     * @return Collection<int, array{user:User, total:int, signals:list<array{count:int, text:string}>}>
     */
    public function scan(): Collection
    {
        $this->found = [];

        $this->rejectedRecords();
        $this->farFetchedRecords();
        $this->recordBursts();
        $this->rejectedProfiles();
        $this->rejectedApplications();
        $this->rejectedChangeRequests();
        $this->cancelledBookings();

        if ($this->found === []) {
            return collect();
        }

        $users = User::query()
            ->whereIn('id', array_keys($this->found))
            ->where('role', '!=', 'admin')
            ->whereNull('suspended_at')
            ->get()
            ->keyBy('id');

        return collect($this->found)
            ->filter(fn ($signals, $id) => $users->has($id))
            ->map(function ($signals, $id) use ($users) {
                usort($signals, fn ($a, $b) => $b['count'] <=> $a['count']);

                return [
                    'user' => $users[$id],
                    'total' => array_sum(array_column($signals, 'count')),
                    'signals' => $signals,
                ];
            })
            ->filter(fn ($entry) => $entry['total'] >= self::REVIEW_AT)
            ->sortByDesc('total')
            ->values();
    }

    /** A suggested suspension reason, built from an entry's findings. */
    public static function suggestedReason(array $entry): string
    {
        $parts = array_map(fn ($s) => rtrim($s['text'], '.'), array_slice($entry['signals'], 0, 3));

        return Str::limit(implode('; ', $parts).'.', 480);
    }

    // The suspicious things

    private function rejectedRecords(): void
    {
        $rows = $this->since(DB::table('records'), 'records.user_id', 'records.updated_at')
            ->where('records.status', 'rejected')
            ->groupBy('records.user_id')
            ->selectRaw('records.user_id as uid, count(*) as n')
            ->get();

        foreach ($rows as $row) {
            $this->add($row->uid, $row->n, $this->count($row->n, 'leaderboard record').' rejected by an administrator.');
        }
    }

    /** Claims far above the best approved count for the same trick. */
    private function farFetchedRecords(): void
    {
        $best = DB::table('records')
            ->where('status', 'approved')
            ->groupBy('trick_key')
            ->selectRaw('trick_key, max(catches) as best')
            ->pluck('best', 'trick_key');

        if ($best->isEmpty()) {
            return;
        }

        $claims = $this->since(DB::table('records'), 'records.user_id', 'records.created_at')
            ->whereIn('records.trick_key', $best->keys())
            ->select('records.user_id as uid', 'records.trick', 'records.trick_key', 'records.catches')
            ->get()
            ->filter(function ($r) use ($best) {
                $top = (int) $best[$r->trick_key];

                return $top >= self::CLAIM_FLOOR && $r->catches > self::CLAIM_FACTOR * $top;
            })
            ->groupBy('uid');

        foreach ($claims as $uid => $records) {
            $first = $records->first();

            $this->add($uid, $records->count(), $this->count($records->count(), 'record')
                .' claiming far more catches than anyone on the board (for example '
                .number_format($first->catches).' on '.$first->trick.', where the best is '
                .number_format((int) $best[$first->trick_key]).').');
        }
    }

    private function recordBursts(): void
    {
        $rows = $this->since(DB::table('records'), 'records.user_id', 'records.created_at')
            ->where('records.created_at', '>=', now()->subDay())
            ->groupBy('records.user_id')
            ->havingRaw('count(*) > ?', [self::RECORD_BURST])
            ->selectRaw('records.user_id as uid, count(*) as n')
            ->get();

        foreach ($rows as $row) {
            $this->add($row->uid, 1, $row->n.' leaderboard records logged in the last 24 hours.');
        }
    }

    private function rejectedProfiles(): void
    {
        $rows = $this->since(DB::table('diabolo_profiles'), 'diabolo_profiles.user_id', 'diabolo_profiles.updated_at')
            ->where('diabolo_profiles.status', 'rejected')
            ->select('diabolo_profiles.user_id as uid')
            ->get();

        foreach ($rows as $row) {
            $this->add($row->uid, 1, 'Their Diabololist profile was rejected by an administrator.');
        }
    }

    private function rejectedApplications(): void
    {
        $rows = $this->since(DB::table('tutor_applications'), 'tutor_applications.user_id', 'tutor_applications.updated_at')
            ->where('tutor_applications.status', 'rejected')
            ->groupBy('tutor_applications.user_id')
            ->selectRaw('tutor_applications.user_id as uid, count(*) as n')
            ->get();

        foreach ($rows as $row) {
            $this->add($row->uid, $row->n, $this->count($row->n, 'tutor application').' rejected.');
        }
    }

    private function rejectedChangeRequests(): void
    {
        $rows = $this->since(DB::table('tutorial_change_requests'), 'tutorial_change_requests.requested_by', 'tutorial_change_requests.updated_at')
            ->where('tutorial_change_requests.status', 'rejected')
            ->groupBy('tutorial_change_requests.requested_by')
            ->selectRaw('tutorial_change_requests.requested_by as uid, count(*) as n')
            ->get();

        foreach ($rows as $row) {
            $this->add($row->uid, $row->n, $this->count($row->n, 'tutorial change request').' rejected.');
        }
    }

    private function cancelledBookings(): void
    {
        $rows = $this->since(DB::table('bookings'), 'bookings.student_id', 'bookings.updated_at')
            ->where('bookings.status', 'cancelled')
            ->groupBy('bookings.student_id')
            ->havingRaw('count(*) >= ?', [self::CANCEL_LIMIT])
            ->selectRaw('bookings.student_id as uid, count(*) as n')
            ->get();

        foreach ($rows as $row) {
            $this->add($row->uid, $row->n, $row->n.' tutor bookings cancelled after making them.');
        }
    }

    // Helpers

    /** Only count activity since the account was last marked "Looks fine". */
    private function since(Builder $query, string $userColumn, string $timeColumn): Builder
    {
        return $query
            ->join('users as su', 'su.id', '=', $userColumn)
            ->where(function ($w) use ($timeColumn) {
                $w->whereNull('su.suspicion_cleared_at')
                    ->orWhereColumn($timeColumn, '>', 'su.suspicion_cleared_at');
            });
    }

    private function add(int|string $userId, int|string $count, string $text): void
    {
        $this->found[(int) $userId][] = ['count' => (int) $count, 'text' => $text];
    }

    /** "1 record" or "3 records". */
    private function count(int|string $n, string $noun): string
    {
        $n = (int) $n;

        return $n.' '.($n === 1 ? $noun : Str::plural($noun));
    }
}
