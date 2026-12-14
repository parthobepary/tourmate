<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tour_poll_id',
    'tour_poll_option_id',
    'user_id',
])]
class TourPollVote extends Model
{
    /**
     * @return BelongsTo<TourPoll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(TourPoll::class, 'tour_poll_id');
    }

    /**
     * @return BelongsTo<TourPollOption, $this>
     */
    public function option(): BelongsTo
    {
        return $this->belongsTo(TourPollOption::class, 'tour_poll_option_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
