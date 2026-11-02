<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One slot a tutor has opened for booking (FR11).
 *
 * @property int         $id
 * @property int         $tutor_profile_id
 * @property Carbon      $starts_at
 * @property int         $minutes
 * @property int         $capacity
 * @property string      $mode
 * @property string|null $note
 * @property string|null $series
 */
class Availability extends Model
{
    /**
     * What a slot may be offered as.
     *
     * @var list<string>
     */
    public const MODES = ['online', 'in_person', 'either'];

    /** Lengths a tutor may choose, in minutes. */
    public const LENGTHS = [30, 45, 60, 90, 120];

    /** The most students one slot may take. */
    public const MAX_CAPACITY = 20;

    /** A booking holds place n of slot s as held_slot = s x SEAT_SPAN + n. */
    public const SEAT_SPAN = 100;

    /** @var list<string> */
    protected $fillable = [
        'tutor_profile_id',
        'starts_at',
        'minutes',
        'capacity',
        'mode',
        'note',
        'series',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'minutes' => 'integer',
            'capacity' => 'integer',
        ];
    }

    // Relationships

    public function tutorProfile(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** The bookings currently holding a place in this slot. */
    public function heldBy(): HasMany
    {
        return $this->hasMany(Booking::class)->whereNotNull('held_slot');
    }

    // Places

    /** How many places are taken: each booking takes one per person it brings. */
    public function seatsTaken(): int
    {
        return (int) ($this->relationLoaded('heldBy') ? $this->heldBy->sum('party_size') : $this->heldBy()->sum('party_size'));
    }

    /** How many places are still free. */
    public function seatsLeft(): int
    {
        return max(0, (int) $this->capacity - $this->seatsTaken());
    }

    public function isFull(): bool
    {
        return $this->seatsLeft() === 0;
    }

    /** Opened as part of a weekly repeat. */
    public function isWeekly(): bool
    {
        return filled($this->series);
    }

    /** A slot for more than one student. */
    public function isGroup(): bool
    {
        return (int) $this->capacity > 1;
    }

    /** Whether this student already holds a place in the slot. */
    public function isHeldBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $holders = $this->relationLoaded('heldBy') ? $this->heldBy : $this->heldBy()->get();

        return $holders->contains('student_id', $user->id);
    }

    /**
     * A number for the next booking's hold, unique within this slot. Places are
     * counted from party sizes; this number only keeps each hold distinct.
     */
    public function nextHoldNumber(): int
    {
        $holders = $this->relationLoaded('heldBy') ? $this->heldBy : $this->heldBy()->get();
        $used = $holders->map(fn (Booking $booking): int => (int) $booking->held_slot % self::SEAT_SPAN)->all();

        foreach (range(1, self::SEAT_SPAN - 1) as $number) {
            if (! in_array($number, $used, true)) {
                return $number;
            }
        }

        return self::SEAT_SPAN - 1;
    }

    /** The value a booking stores to hold place n of this slot. */
    public function seatKey(int $seat): int
    {
        return $this->id * self::SEAT_SPAN + $seat;
    }

    /** "1 student" or "up to 6 students". */
    public function getCapacityLabelAttribute(): string
    {
        return $this->isGroup() ? 'up to '.$this->capacity.' students' : '1 student';
    }

    // Query scopes

    /** Slots with at least one place still free. */
    public function scopeHasSeatsLeft(Builder $query): Builder
    {
        return $query->whereRaw(
            '(select coalesce(sum(bookings.party_size), 0) from bookings where bookings.availability_id = availabilities.id'
            .' and bookings.held_slot is not null) < availabilities.capacity'
        );
    }

    /** Slots that have not already happened. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    /** The seven days beginning on the given Monday. */
    public function scopeDuringWeek(Builder $query, Carbon $monday): Builder
    {
        return $query->whereBetween('starts_at', [
            $monday->copy()->startOfDay(),
            $monday->copy()->addDays(6)->endOfDay(),
        ]);
    }

    public function scopeChronological(Builder $query): Builder
    {
        return $query->orderBy('starts_at')->orderBy('id');
    }

    // When it is

    public function getEndsAtAttribute(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->minutes);
    }

    public function hasPassed(): bool
    {
        return $this->starts_at->isPast();
    }

    /** Whether two slots cover any of the same time. */
    public function overlaps(Carbon $start, int $minutes): bool
    {
        $end = $start->copy()->addMinutes($minutes);

        return $start->lt($this->ends_at) && $end->gt($this->starts_at);
    }

    // Display

    /** The short form used on a calendar chip, for example "2:00p". */
    public function getChipLabelAttribute(): string
    {
        return strtolower($this->starts_at->format('g:ia'));
    }

    /** The long form, for example "Thursday 7 Aug, 4:00 PM". */
    public function getWhenLabelAttribute(): string
    {
        return $this->starts_at->format('l j M, g:i A');
    }

    public function getLengthLabelAttribute(): string
    {
        if ($this->minutes < 60) {
            return $this->minutes.' min';
        }

        $hours = intdiv($this->minutes, 60);
        $rest = $this->minutes % 60;

        return $rest === 0
            ? $hours.($hours === 1 ? ' hour' : ' hours')
            : $hours.' hr '.$rest.' min';
    }

    public function getModeLabelAttribute(): string
    {
        return TutorProfile::labelForMode($this->mode);
    }

    /**
     * How this slot may be taken (both, if the tutor left it open).
     *
     * @return list<string>
     */
    public function bookableModes(): array
    {
        return $this->mode === 'either' ? TutorProfile::MODES : [$this->mode];
    }

    /** Whether a student may ask for this slot in a given way. */
    public function allowsMode(string $mode): bool
    {
        return in_array($mode, $this->bookableModes(), true);
    }
}
