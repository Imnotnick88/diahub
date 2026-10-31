<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tutorial entry for the Tutorial Hub module (FR06/FR07).
 *
 * @property int         $id
 * @property string      $title
 * @property string|null $description
 * @property string      $skill_level
 * @property string|null $video_url
 * @property string|null $duration
 * @property string|null $contributor_name
 * @property string|null $contributor_country
 * @property int         $views
 */
class Tutorial extends Model
{
    /**
     * Skill levels accepted throughout the module.
     *
     * @var list<string>
     */
    public const SKILL_LEVELS = ['beginner', 'intermediate', 'advanced'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'skill_level',
        'video_url',
        'duration',
        'contributor_name',
        'contributor_country',
        'views',
        'youtube_video_id',
        'youtube_playlist_id',
        'playlist_title',
        'source_channel',
        'source_channel_url',
        'published_at',
        'submitted_by',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'views' => 'integer',
        'published_at' => 'datetime',
    ];

    // Query scopes

    /** Limit the query to featured tutorials (those with no contributor). */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->whereNull('contributor_name');
    }

    /** Limit the query to community contributions. */
    public function scopeContributions(Builder $query): Builder
    {
        return $query->whereNotNull('contributor_name');
    }

    /** Limit the query to a single skill level. */
    public function scopeLevel(Builder $query, ?string $level): Builder
    {
        if (in_array($level, self::SKILL_LEVELS, true)) {
            $query->where('skill_level', $level);
        }

        return $query;
    }

    /** Filters by a search term across title, description and contributor. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term) {
            $inner->where('title', 'like', '%'.$term.'%')
                ->orWhere('description', 'like', '%'.$term.'%')
                ->orWhere('contributor_name', 'like', '%'.$term.'%');
        });
    }

    // Accessors

    /** Gets the YouTube video ID from any saved URL format. */
    public function getYoutubeIdAttribute(): ?string
    {
        // Imported tutorials store the ID; hand-added ones only have the URL.
        if (filled($this->attributes['youtube_video_id'] ?? null)) {
            return $this->attributes['youtube_video_id'];
        }

        if (blank($this->video_url)) {
            return null;
        }

        $pattern = '%(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})%i';

        return preg_match($pattern, $this->video_url, $matches) === 1
            ? $matches[1]
            : null;
    }

    /** The YouTube thumbnail used on the tutorial cards, where available. */
    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->youtube_id
            ? 'https://img.youtube.com/vi/'.$this->youtube_id.'/hqdefault.jpg'
            : null;
    }

    /** The embeddable player URL used on the watch page. */
    public function getEmbedUrlAttribute(): ?string
    {
        return $this->youtube_id
            ? 'https://www.youtube.com/embed/'.$this->youtube_id
            : null;
    }

    /** A readable label for the skill level, e.g. "Beginner". */
    public function getSkillLevelLabelAttribute(): string
    {
        return ucfirst($this->skill_level);
    }

    // Helpers

    /** Whether this entry was submitted by a community contributor. */
    public function isContribution(): bool
    {
        return filled($this->contributor_name);
    }

    /** The account that put this tutorial into the library. */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** Change requests raised against this tutorial. */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(TutorialChangeRequest::class);
    }

    /** Whether a given user submitted this tutorial. */
    public function isOwnedBy(?User $user): bool
    {
        return $user !== null
            && $this->submitted_by !== null
            && $this->submitted_by === $user->id;
    }

    /** Whether a change request is already waiting for review. */
    public function hasPendingRequest(): bool
    {
        return $this->changeRequests()->where('status', 'pending')->exists();
    }

    /** Increment the view counter when the watch page is opened. */
    public function recordView(): void
    {
        $this->increment('views');
    }
}
