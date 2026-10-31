<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A logged personal record (FR27, FR28). */
class Record extends Model
{
    use HasFactory;

    /** Review states, in the order a record passes through them. */
    public const STATUSES = ['pending', 'approved', 'rejected'];

    /** What a person may set. */
    public const EDITABLE_FIELDS = [
        'trick',
        'catches',
        'achieved_on',
        'video_url',
        'note',
    ];

    protected $fillable = [
        'user_id',
        'status',
        'trick',
        'trick_key',
        'catches',
        'achieved_on',
        'video_url',
        'video_id',
        'note',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'catches' => 'integer',
            'achieved_on' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    // Who it belongs to

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Grouping tricks

    /** The folded form of a trick name, used to decide which board a record belongs on. */
    public static function keyFor(string $trick): string
    {
        $folded = strtolower(trim($trick));
        $folded = preg_replace('/[^a-z0-9 ]+/', ' ', $folded) ?? $folded;
        $folded = preg_replace('/\s+/', ' ', $folded) ?? $folded;

        return trim($folded);
    }

    // Finding records

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /** Best first. */
    public function scopeRanked(Builder $query): Builder
    {
        return $query->orderByDesc('catches')
            ->orderBy('achieved_on')
            ->orderBy('id');
    }

    public function scopeOnBoard(Builder $query, ?string $trick): Builder
    {
        $key = $trick === null ? '' : self::keyFor($trick);

        return $key === '' ? $query : $query->where('trick_key', $key);
    }

    // What a reader may see

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }

    /** An approved record is public. */
    public function isVisibleTo(?User $user): bool
    {
        if ($this->isApproved()) {
            return true;
        }

        return $this->isOwnedBy($user) || ($user !== null && $user->isAdmin());
    }

    // The video

    /** The eleven-character YouTube ID within a pasted address. */
    public static function videoIdWithin(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $pattern = '%(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})%i';

        return preg_match($pattern, $url, $matches) === 1 ? $matches[1] : null;
    }

    public function getVideoIdentifierAttribute(): ?string
    {
        return filled($this->attributes['video_id'] ?? null)
            ? $this->attributes['video_id']
            : self::videoIdWithin($this->video_url);
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return $this->video_identifier
            ? 'https://www.youtube.com/embed/'.$this->video_identifier
            : null;
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->video_identifier
            ? 'https://img.youtube.com/vi/'.$this->video_identifier.'/hqdefault.jpg'
            : null;
    }

    // Display

    public function getCatchesLabelAttribute(): string
    {
        return number_format($this->catches).' '.($this->catches === 1 ? 'catch' : 'catches');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'On the board',
            'rejected' => 'Not accepted',
            default => 'Awaiting review',
        };
    }
}
