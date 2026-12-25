<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The record that one person travelled on one finished trip.
 *
 * This is the unit the trust figure on a profile is built from. It is
 * written when a planner closes a trip off and confirms who actually
 * went — never inferred from membership, because being accepted onto a
 * trip and going on it are not the same thing.
 */
#[Fillable([
    'tour_plan_id',
    'user_id',
    'confirmed_by_id',
])]
class TripCompletion extends Model
{
    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The person who travelled.
     *
     * @return BelongsTo<User, $this>
     */
    public function traveller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The planner who confirmed they were there.
     *
     * @return BelongsTo<User, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_id');
    }
}
