<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tour_plan_id',
    'day_number',
    'title',
    'description',
    'place',
])]
class TourItineraryDay extends Model
{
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
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'day_number' => $this->day_number,
            'title' => $this->title,
            'description' => $this->description,
            'place' => $this->place,
        ];
    }
}
