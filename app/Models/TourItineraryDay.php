<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tour_plan_id',
    'day_number',
    'title',
    'description',
    'place',
])]
class TourItineraryDay extends Model
{
    /** @use HasFactory<\Database\Factories\TourItineraryDayFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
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
     * The stops of this day, in the order the group put them.
     *
     * @return HasMany<ItineraryStop, $this>
     */
    public function stops(): HasMany
    {
        return $this->hasMany(ItineraryStop::class)->orderBy('position');
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(string $currency = Money::DEFAULT_CURRENCY): array
    {
        return [
            'id' => $this->id,
            'day_number' => $this->day_number,
            'title' => $this->title,
            'description' => $this->description,
            'place' => $this->place,
            'stops' => $this->relationLoaded('stops')
                ? $this->stops->map(fn (ItineraryStop $stop): array => $stop->toListArray($currency))->all()
                : [],
        ];
    }
}
