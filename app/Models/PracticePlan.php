<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * One saved four-week Personal Practice Plan.
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $title
 * @property string      $level
 * @property string      $goal
 * @property int         $minutes_per_week
 * @property string|null $summary
 * @property list<array{week:int, focus:string, sessions:list<array{key:string, tutorial_id:int, title:string, minutes:int, task:string}>}> $weeks
 * @property list<string>|null $completed
 * @property string      $source
 * @property string|null $model
 */
class PracticePlan extends Model
{
    /** Every plan runs for four weeks. */
    public const WEEKS = 4;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'title',
        'level',
        'goal',
        'minutes_per_week',
        'summary',
        'weeks',
        'completed',
        'source',
        'model',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'minutes_per_week' => 'integer',
        'weeks' => 'array',
        'completed' => 'array',
    ];

    // Relationships

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Query scopes

    public function scopeOwnedBy(Builder $query, ?User $user): Builder
    {
        return $query->where('user_id', $user?->id ?? 0);
    }

    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }

    // Sessions and progress

    /**
     * Every session in the plan, in order.
     *
     * @return list<array{key:string, tutorial_id:int, title:string, minutes:int, task:string, week:int}>
     */
    public function sessions(): array
    {
        $all = [];

        foreach ((array) $this->weeks as $week) {
            foreach ((array) ($week['sessions'] ?? []) as $session) {
                $all[] = $session + ['week' => (int) $week['week']];
            }
        }

        return $all;
    }

    /** Whether a session key belongs to this plan. */
    public function hasSession(string $key): bool
    {
        return in_array($key, array_column($this->sessions(), 'key'), true);
    }

    public function isDone(string $key): bool
    {
        return in_array($key, (array) $this->completed, true);
    }

    /** Tick a session off, or untick it. */
    public function toggle(string $key): bool
    {
        $done = (array) $this->completed;

        if (in_array($key, $done, true)) {
            $this->completed = array_values(array_diff($done, [$key]));

            return false;
        }

        $done[] = $key;
        $this->completed = array_values(array_unique($done));

        return true;
    }

    public function totalSessions(): int
    {
        return count($this->sessions());
    }

    public function doneCount(): int
    {
        return count(array_filter(
            $this->sessions(),
            fn (array $session): bool => $this->isDone($session['key'])
        ));
    }

    public function progressPercent(): int
    {
        $total = $this->totalSessions();

        return $total === 0 ? 0 : (int) round($this->doneCount() / $total * 100);
    }

    public function isFinished(): bool
    {
        return $this->totalSessions() > 0 && $this->doneCount() === $this->totalSessions();
    }

    /** The week the plan has reached, counted from the day it was saved. */
    public function currentWeek(): int
    {
        $days = (int) floor(($this->created_at ?? now())->diffInDays(now(), true));

        return max(1, min(self::WEEKS, intdiv($days, 7) + 1));
    }

    /**
     * The sessions still to do in the current week, or in the first unfinished week.
     *
     * @return list<array{key:string, tutorial_id:int, title:string, minutes:int, task:string, week:int}>
     */
    public function nextSessions(int $limit = 3): array
    {
        $open = array_values(array_filter(
            $this->sessions(),
            fn (array $session): bool => ! $this->isDone($session['key'])
        ));

        $thisWeek = array_values(array_filter(
            $open,
            fn (array $session): bool => $session['week'] === $this->currentWeek()
        ));

        return array_slice($thisWeek !== [] ? $thisWeek : $open, 0, $limit);
    }

    /**
     * The tutorials the plan links to that are still in the library, by id.
     *
     * @return Collection<int, Tutorial>
     */
    public function tutorials(): Collection
    {
        $ids = array_values(array_unique(array_column($this->sessions(), 'tutorial_id')));

        return Tutorial::query()->whereKey($ids)->get()->keyBy('id');
    }

    // Display

    public function getLevelLabelAttribute(): string
    {
        return ucfirst($this->level);
    }

    /** "2 h 30 min a week" */
    public function getTimeLabelAttribute(): string
    {
        return self::minutesLabel($this->minutes_per_week).' a week';
    }

    public static function minutesLabel(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $left = $minutes % 60;

        return match (true) {
            $hours === 0 => $left.' min',
            $left === 0 => $hours.' h',
            default => $hours.' h '.$left.' min',
        };
    }

    /** Whether Gemini wrote the plan, rather than DiaHub's own rules. */
    public function cameFromAi(): bool
    {
        return $this->source === 'gemini';
    }
}
