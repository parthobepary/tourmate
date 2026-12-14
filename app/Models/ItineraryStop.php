<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stop in a day of the trip's plan.
 *
 * A stop is what the group does at a particular time in a particular
 * place. It carries the group's own estimate of what it will cost —
 * which is deliberately kept apart from the money the trip has actually
 * spent, because an estimate and a receipt are different things.
 */
#[Fillable([
    'tour_itinerary_day_id',
    'title',
    'place',
    'starts_at',
    'ends_at',
    'duration_minutes',
    'note',
    'estimated_cost',
    'category',
    'position',
    'place_id',
    'latitude',
    'longitude',
    'verified_at',
])]
class ItineraryStop extends Model
{
    /**
     * The budget headings a stop's estimate can fall under. The same six
     * the expenses use, so an estimate and an actual of the same kind
     * can be compared directly.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        TripExpense::CATEGORY_TRANSPORT,
        TripExpense::CATEGORY_ACCOMMODATION,
        TripExpense::CATEGORY_FOOD,
        TripExpense::CATEGORY_TICKETS,
        TripExpense::CATEGORY_SHOPPING,
        TripExpense::CATEGORY_OTHER,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'estimated_cost' => 'integer',
            'position' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * When the stop starts, as "HH:MM".
     *
     * The column holds a time of day, not a moment in time. Casting it
     * as a datetime would glue today's date onto it, so the value would
     * be a different day from one day to the next — and a plan is
     * read across several days. The time is kept as the string it
     * already is.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function startsAt(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?string => $this->asTime($value),
            set: fn (mixed $value): ?string => $this->asTime($value),
        );
    }

    /**
     * When the stop ends, as "HH:MM".
     *
     * @return Attribute<string|null, string|null>
     */
    protected function endsAt(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?string => $this->asTime($value),
            set: fn (mixed $value): ?string => $this->asTime($value),
        );
    }

    /**
     * A time as "HH:MM", or nothing.
     *
     * The value may come from the database as "08:00:00", from the
     * composer as "08:00", or from a Carbon if something upstream
     * built one. All three mean the same time of day.
     */
    private function asTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i');
        }

        $value = trim((string) $value);

        if (! preg_match('/^(\d{1,2}):(\d{2})/', $value, $matches)) {
            return null;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    /**
     * @return BelongsTo<TourItineraryDay, $this>
     */
    public function tourItineraryDay(): BelongsTo
    {
        return $this->belongsTo(TourItineraryDay::class);
    }

    /**
     * The canonical place this stop is at, when the group looked it up.
     *
     * @return BelongsTo<Place, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    /**
     * Whether this stop has a position that can be put on a map.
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
     * The estimate as it should be shown.
     */
    public function estimatedCostDisplay(string $currency = Money::DEFAULT_CURRENCY): string
    {
        if ($this->estimated_cost === null) {
            return '—';
        }

        return Money::display($this->estimated_cost, $currency);
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(string $currency = Money::DEFAULT_CURRENCY): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'place' => $this->place,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'duration_minutes' => $this->duration_minutes,
            'note' => $this->note,
            'estimated_cost' => $this->estimated_cost,
            'estimated_cost_display' => $this->estimatedCostDisplay($currency),
            'category' => $this->category,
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
