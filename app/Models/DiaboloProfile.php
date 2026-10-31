<?php

namespace App\Models;

use App\Support\ProfilePhotoStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A performer's entry in the Diabololist directory (FR23 to FR26).
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $status
 * @property string      $display_name
 * @property string|null $headline
 * @property string      $skill_level
 * @property string      $location
 * @property string|null $country
 * @property int|null    $years_active
 * @property string      $career_history
 * @property string|null $achievements
 * @property bool        $available_for_events
 * @property string|null $photo_path
 * @property string|null $contact_email
 * @property string|null $contact_phone
 */
class DiaboloProfile extends Model
{
    /**
     * Skill levels, shared with the Tutorial Hub.
     *
     * @var list<string>
     */
    public const SKILL_LEVELS = ['beginner', 'intermediate', 'advanced'];

    /** @var list<string> */
    public const STATUSES = ['pending', 'approved', 'rejected'];

    /**
     * Fields the owner fills in.
     *
     * @var list<string>
     */
    public const EDITABLE_FIELDS = [
        'display_name',
        'headline',
        'skill_level',
        'location',
        'country',
        'years_active',
        'career_history',
        'achievements',
        'available_for_events',
        'contact_email',
        'contact_phone',
        'website_url',
        'instagram_url',
        'youtube_url',
    ];

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'status',
        'display_name',
        'headline',
        'skill_level',
        'location',
        'country',
        'years_active',
        'career_history',
        'achievements',
        'available_for_events',
        'photo_path',
        'photo_name',
        'contact_email',
        'contact_phone',
        'website_url',
        'instagram_url',
        'youtube_url',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    /**
     * Hide the internal storage path; templates use photo_url.
     *
     * @var list<string>
     */
    protected $hidden = ['photo_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'available_for_events' => 'boolean',
            'years_active' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    // Relationships

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Query scopes

    /** The published directory. */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeReviewed(Builder $query): Builder
    {
        return $query->whereIn('status', ['approved', 'rejected']);
    }

    /** Filter by skill level (FR26). */
    public function scopeLevel(Builder $query, ?string $level): Builder
    {
        if (in_array($level, self::SKILL_LEVELS, true)) {
            $query->where('skill_level', $level);
        }

        return $query;
    }

    /** Filter by location (FR26). */
    public function scopeLocation(Builder $query, ?string $location): Builder
    {
        $location = trim((string) $location);

        if ($location !== '' && $location !== 'all') {
            $query->where('location', $location);
        }

        return $query;
    }

    /** Free-text search across name, specialty, career and achievements (FR25). */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term) {
            foreach (['display_name', 'headline', 'career_history', 'achievements', 'location'] as $column) {
                $inner->orWhere($column, 'like', '%'.$term.'%');
            }
        });
    }

    // Accessors

    /** A URL for the profile picture, or null when none was uploaded. */
    public function getPhotoUrlAttribute(): ?string
    {
        return app(ProfilePhotoStorage::class)->url($this->attributes['photo_path'] ?? null);
    }

    /** Initials shown in place of a missing picture. */
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->display_name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    public function getSkillLevelLabelAttribute(): string
    {
        return ucfirst($this->skill_level);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'Published',
            'rejected' => 'Declined',
            default => 'Awaiting review',
        };
    }

    /** Where the performer is, written as one line. */
    public function getPlaceAttribute(): string
    {
        return $this->country
            ? $this->location.', '.$this->country
            : $this->location;
    }

    /** Whether any means of contact was supplied at all. */
    public function getHasContactDetailsAttribute(): bool
    {
        foreach (['contact_email', 'contact_phone', 'website_url', 'instagram_url', 'youtube_url'] as $field) {
            if (filled($this->{$field})) {
                return true;
            }
        }

        return false;
    }

    // Helpers

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function wasRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }

    /** Who may open this profile's page. */
    public function isVisibleTo(?User $user): bool
    {
        if ($this->isApproved()) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || $this->isOwnedBy($user));
    }

    /** Who may see the contact details. */
    public function contactVisibleTo(?User $user): bool
    {
        return $user !== null;
    }

    /** Whether the owner may still change this profile. */
    public function isEditableBy(?User $user): bool
    {
        return $user !== null && ($this->isOwnedBy($user) || $user->isAdmin());
    }
}
