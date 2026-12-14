<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tour_poll_id',
    'label',
    'note',
    'position',
])]
class TourPollOption extends Model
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
     * @return BelongsTo<TourPoll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(TourPoll::class, 'tour_poll_id');
    }

    /**
     * The votes cast for this option.
     *
     * @return HasMany<TourPollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(TourPollVote::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'note' => $this->note,
            'position' => $this->position,
        ];
    }
}
