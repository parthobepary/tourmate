<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change to a booking request.
 *
 * The request's own status says where it is now; this says how it got
 * there. A request's history is the record that makes its status
 * **auditable** — a traveller can see that a guide accepted on one day
 * and the job was marked done on another.
 */
#[Fillable([
    'guide_booking_request_id',
    'user_id',
    'from_status',
    'to_status',
    'note',
])]
class GuideBookingRequestEvent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * The request this event belongs to.
     *
     * @return BelongsTo<GuideBookingRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(GuideBookingRequest::class, 'guide_booking_request_id');
    }

    /**
     * Whoever made the change.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The event as the history shows it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'to_status_label' => GuideBookingRequest::statusLabels()[$this->to_status] ?? $this->to_status,
            'note' => $this->note,
            'actor' => $this->actor?->toSummaryArray(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
