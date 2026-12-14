<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tour_plan_id',
    'name',
    'note',
    'position',
    'place_id',
    'latitude',
    'longitude',
    'verified_at',
])]
class TourPlace extends Model
{
    /** @use HasFactory<\Database\Factories\TourPlaceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The canonical place this row points at, when the group picked one
     * from the search rather than typing a name.
     *
     * @return BelongsTo<Place, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    /**
     * Whether this place has a position that can be put on a map.
     */
    public function hasPosition(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Whether the position came from a provider rather than from the
     * group's own fingers.
     */
    public function isVerified(): bool
    {
        return $this->verified_at !== null;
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
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'note' => $this->note,
            'position' => $this->position,
            'place_id' => $this->place_id,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'coordinates' => $this->coordinates(),
            'is_verified' => $this->isVerified(),
            'verified_at' => $this->verified_at?->toIso8601String(),
        ];
    }
}
