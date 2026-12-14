<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A property on a trip's shortlist.
 *
 * The shortlist is the group's own list of places they are considering.
 * It is **not** a booking — nothing here reserves anything, and the
 * page says so.
 */
#[Fillable([
    'tour_plan_id',
    'accommodation_listing_id',
    'note',
    'position',
])]
class TourAccommodation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * The trip.
     *
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The property on the list.
     *
     * @return BelongsTo<AccommodationListing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(AccommodationListing::class, 'accommodation_listing_id');
    }
}
