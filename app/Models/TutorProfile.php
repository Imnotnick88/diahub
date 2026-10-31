<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A tutor's listing in the scheduling directory (FR10).
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $display_name
 * @property string|null $headline
 * @property string      $bio
 * @property string      $skill_level
 * @property string      $location
 * @property int|null    $years_teaching
 * @property bool        $offers_online
 * @property bool        $offers_in_person
 * @property int|null    $hourly_rate
 * @property bool        $is_listed
 */
class TutorProfile extends Model
{
    /**
     * Skill levels, shared with the Tutorial Hub and Diabololist.
     *
     * @var list<string>
     */
    public const SKILL_LEVELS = ['beginner', 'intermediate', 'advanced'];

    /**
     * How a lesson may be given (FR12).
     *
     * @var list<string>
     */
    public const MODES = ['online', 'in_person'];

    /**
     * What the tutor fills in.
     *
     * @var list<string>
     */
    public const EDITABLE_FIELDS = [
        'display_name',
        'headline',
        'bio',
        'skill_level',
        'location',
        'years_teaching',
        'offers_online',
        'offers_in_person',
        'hourly_rate',
    ];

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'display_name',
        'headline',
        'bio',
        'skill_level',
        'location',
        'years_teaching',
        'offers_online',
        'offers_in_person',
        'hourly_rate',
        'is_listed',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'years_teaching' => 'integer',
            'hourly_rate' => 'integer',
            'offers_online' => 'boolean',
            'offers_in_person' => 'boolean',
            'is_listed' => 'boolean',
        ];
    }

    // Relationships

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'tutor_id', 'user_id');
    }

    /** Ratings students have left after their lessons. */
    public function reviews(): HasMany
    {
        return $this->hasMany(TutorReview::class, 'tutor_id', 'user_id');
    }

    // Query scopes

    /** The directory. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->where('is_listed', true);
    }

    /** Filter by the level taught. */
    public function scopeLevel(Builder $query, ?string $level): Builder
    {
        if (in_array($level, self::SKILL_LEVELS, true)) {
            $query->where('skill_level', $level);
        }

        return $query;
    }

    /** Filter by how lessons are given (FR12). */
    public function scopeMode(Builder $query, ?string $mode): Builder
    {
        if ($mode === 'online') {
            $query->where('offers_online', true);
        } elseif ($mode === 'in_person') {
            $query->where('offers_in_person', true);
        }

        return $query;
    }

    /** Free-text search over name, specialty, bio and place. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term) {
            foreach (['display_name', 'headline', 'bio', 'location'] as $column) {
                $inner->orWhere($column, 'like', '%'.$term.'%');
            }
        });
    }

    // What this tutor offers

    /**
     * The ways this tutor teaches, as stored values.
     *
     * @return list<string>
     */
    public function modes(): array
    {
        $modes = [];

        if ($this->offers_online) {
            $modes[] = 'online';
        }

        if ($this->offers_in_person) {
            $modes[] = 'in_person';
        }

        return $modes;
    }

    /** Whether this tutor teaches a given way at all. */
    public function offers(string $mode): bool
    {
        return in_array($mode, $this->modes(), true);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }

    // Display

    public static function labelForMode(string $mode): string
    {
        return match ($mode) {
            'online' => 'Online',
            'in_person' => 'In-person',
            'either' => 'Online or in-person',
            default => ucfirst(str_replace('_', ' ', $mode)),
        };
    }

    /** Subtitle on a directory card, e.g. "Kuala Lumpur &middot; 7 yrs teaching". */
    public function getSummaryLineAttribute(): string
    {
        $parts = [$this->location];

        if ($this->years_teaching !== null) {
            $parts[] = $this->years_teaching.' yrs teaching';
        }

        return implode(' · ', $parts);
    }

    public function getSkillLevelLabelAttribute(): string
    {
        return ucfirst($this->skill_level);
    }

    /** The rate as it is written on the card, or null when none was given. */
    public function getRateLabelAttribute(): ?string
    {
        return $this->hourly_rate === null
            ? null
            : 'RM '.number_format($this->hourly_rate);
    }

    /** Initials standing in for a photograph. */
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->display_name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }
}
