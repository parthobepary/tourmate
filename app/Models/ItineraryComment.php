<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A remark or a suggestion on the trip's plan.
 *
 * A suggestion is a proposed change — "let's do the hike on day two
 * instead" — and the planner can mark it dealt with. An ordinary comment
 * is just talk about the plan.
 */
#[Fillable([
    'tour_plan_id',
    'user_id',
    'tour_itinerary_day_id',
    'itinerary_stop_id',
    'body',
    'is_suggestion',
    'is_resolved',
])]
class ItineraryComment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_suggestion' => 'boolean',
            'is_resolved' => 'boolean',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<TourItineraryDay, $this>
     */
    public function tourItineraryDay(): BelongsTo
    {
        return $this->belongsTo(TourItineraryDay::class);
    }

    /**
     * @return BelongsTo<ItineraryStop, $this>
     */
    public function itineraryStop(): BelongsTo
    {
        return $this->belongsTo(ItineraryStop::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'is_suggestion' => $this->is_suggestion,
            'is_resolved' => $this->is_resolved,
            'user' => $this->user?->toSummaryArray(),
            'day_id' => $this->tour_itinerary_day_id,
            'stop_id' => $this->itinerary_stop_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
