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
 * @property string      $mode
 * @property string|null $note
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

    /** @var list<string> */
    protected $fillable = [
        'tutor_profile_id',
        'starts_at',
        'minutes',
        'mode',
        'note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'minutes' => 'integer',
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

    /** The one booking currently holding this slot, if any. */
    public function heldBy(): HasMany
    {
        return $this->hasMany(Booking::class)->whereNotNull('held_slot');
    }

    // Query scopes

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
