<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A place the app knows about.
 *
 * **The distinction this model exists to keep** is between a place a
 * provider told us about and a place somebody typed. The first has a
 * position, a source and a date it was checked; the second has a name
 * and nothing else. The app never pretends the second is the first.
 *
 * The coordinates are nullable on purpose. A traveller who wrote
 * "the tea stall near the bus stand" has given us a name, not a
 * position, and the app will not invent one — a marker in the wrong
 * place is worse than no marker.
 */
#[Fillable([
    'name',
    'latitude',
    'longitude',
    'address',
    'locality',
    'category',
    'kind',
    'provider',
    'source_url',
    'verified_at',
    'provider_place_id',
])]
class Place extends Model
{
    /** @use HasFactory<\Database\Factories\PlaceFactory> */
    use HasFactory;

    /**
     * A place a provider told us about. It has a position and a source.
     */
    public const KIND_PROVIDER = 'provider';

    /**
     * A place somebody wrote. It has a name, and nothing else unless
     * they added more.
     */
    public const KIND_USER = 'user';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * The trips this place is on.
     *
     * @return HasMany<TourPlace, $this>
     */
    public function tourPlaces(): HasMany
    {
        return $this->hasMany(TourPlace::class);
    }

    /**
     * The people who saved this place to their own list.
     *
     * @return BelongsToMany<User, $this>
     */
    public function savers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_places')
            ->withPivot('note')
            ->withTimestamps();
    }

    /**
     * Whether this place has a position that can be put on a map.
     *
     * A place without a position is still a place — it is on the trip,
     * it is in the list — but it cannot be marked on the map, and the
     * page says so rather than dropping it silently.
     */
    public function hasPosition(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Whether this place came from a provider rather than from a
     * traveller's own fingers.
     */
    public function isVerified(): bool
    {
        return $this->kind === self::KIND_PROVIDER;
    }

    /**
     * The position as the map wants it, or nothing.
     *
     * @return array{lat: float, lng: float}|null
     */
    public function coordinates(): ?array
    {
        if (! $this->hasPosition()) {
            return null;
        }

        return [
            'lat' => (float) $this->latitude,
            'lng' => (float) $this->longitude,
        ];
    }

    /**
     * The place as a search result shows it.
     *
     * @return array<string, mixed>
     */
    public function toSearchArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'locality' => $this->locality,
            'category' => $this->category,
            'kind' => $this->kind,
            'is_verified' => $this->isVerified(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'provider' => $this->provider,
            'source_url' => $this->source_url,
            'verified_at' => $this->verified_at?->toIso8601String(),
        ];
    }

    /**
     * The place as the map shows it.
     *
     * @return array<string, mixed>
     */
    public function toMapArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind,
            'is_verified' => $this->isVerified(),
            'coordinates' => $this->coordinates(),
        ];
    }
}
