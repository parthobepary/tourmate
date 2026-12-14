<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A place on the traveller's own list.
 *
 * This is the wishlist. It is private to the traveller who made it,
 * and it is deliberately **not** the trip's list — a place saved for
 * later is a different thing from a place the group is going to.
 */
#[Fillable([
    'user_id',
    'place_id',
    'note',
])]
class SavedPlace extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Place, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
