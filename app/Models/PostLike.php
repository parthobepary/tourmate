<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'travel_post_id',
    'user_id',
])]
class PostLike extends Model
{
    /**
     * @return BelongsTo<TravelPost, $this>
     */
    public function travelPost(): BelongsTo
    {
        return $this->belongsTo(TravelPost::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
