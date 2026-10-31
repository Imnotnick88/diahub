<?php

namespace App\Models;

use App\Support\Diabolo\BrandCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One saved diabolo design (FR20 to FR22).
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $token
 * @property string      $name
 * @property string      $brand
 * @property string      $cup_hex
 * @property string      $axle_hex
 * @property string      $string_hex
 * @property string      $stick_hex
 * @property string|null $ai_wanted
 * @property string|null $ai_purpose
 * @property string|null $ai_reason
 */
class ConfiguratorSession extends Model
{
    /** How long a share token is. */
    public const TOKEN_LENGTH = 22;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'token',
        'name',
        'brand',
        'model',
        'cup_hex',
        'axle_hex',
        'hub_hex',
        'ring_hex',
        'washer_hex',
        'string_hex',
        'stick_hex',
        'ai_wanted',
        'ai_purpose',
        'ai_reason',
    ];

    // Relationships

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Routing

    /** Designs are found by token, not id, so one link reveals nothing about others. */
    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /** A token no design currently holds. */
    public static function freshToken(): string
    {
        do {
            $token = Str::random(self::TOKEN_LENGTH);
        } while (static::query()->where('token', $token)->exists());

        return $token;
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

    // The design

    /**
     * The design as the configurator reads it.
     *
     * @return array{brand:string, cup_hex:string, axle_hex:string, string_hex:string}
     */
    public function design(): array
    {
        return BrandCatalogue::read($this->only([
            'brand', 'model', 'cup_hex', 'axle_hex',
            'hub_hex', 'ring_hex', 'washer_hex', 'string_hex', 'stick_hex',
        ]));
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }

    /** Whether Gemini chose these colours (FR18). */
    public function cameFromAi(): bool
    {
        return filled($this->ai_reason) || filled($this->ai_wanted);
    }

    // Display

    public function getBrandNameAttribute(): string
    {
        return BrandCatalogue::nameOf($this->brand);
    }

    /** Name of the matching swatch, or null for a free or Gemini colour. */
    public function getCupNameAttribute(): ?string
    {
        return BrandCatalogue::swatchName(BrandCatalogue::cupsFor($this->brand, $this->model), $this->cup_hex);
    }

    public function getAxleNameAttribute(): ?string
    {
        return BrandCatalogue::swatchName(BrandCatalogue::AXLES, $this->axle_hex);
    }

    public function getStringNameAttribute(): ?string
    {
        return BrandCatalogue::swatchName(BrandCatalogue::STRINGS, $this->string_hex);
    }

    /**
     * The three colours in display order, with their part labels.
     *
     * @return list<array{label:string, hex:string, name:?string}>
     */
    public function swatches(): array
    {
        $design = $this->design();
        $swatches = [];

        foreach ([
            'cup' => 'Cups',
            'ring' => 'Stability ring',
            'hub' => 'Hubs',
            'washer' => 'Washers',
            'axle' => 'Axle',
            'string' => 'String',
            'stick' => 'Handsticks',
        ] as $part => $label) {
            // Parts the model lacks get no swatch (a Magforce has no ring).
            if (! BrandCatalogue::modelHas($design['brand'], $design['model'], $part)) {
                continue;
            }

            $hex = $design[$part.'_hex'];

            $swatches[] = [
                'label' => $label,
                'hex' => $hex,
                'name' => BrandCatalogue::swatchName(
                    BrandCatalogue::swatchesFor($design['brand'], $part, $design['model']),
                    $hex
                ),
            ];
        }

        return $swatches;
    }

    public function getModelNameAttribute(): string
    {
        return BrandCatalogue::model($this->brand, $this->model)['name'];
    }
}
