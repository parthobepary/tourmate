<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A review of a guide.
 *
 * **The rule this model exists to keep: a review may only be written by
 * somebody who has actually been looked after.** The review points at a
 * **completed booking request** — one where the traveller confirmed the
 * job was done — and that link cannot be null. A request that was
 * declined, cancelled or never answered is not evidence that anything
 * happened, so it cannot earn a review.
 *
 * A guide cannot review themselves, and one request earns one review.
 */
#[Fillable([
    'guide_profile_id',
    'user_id',
    'guide_booking_request_id',
    'rating',
    'body',
    'is_approved',
    'approved_by',
])]
class GuideReview extends Model
{
    /** @use HasFactory<\Database\Factories\GuideReviewFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_approved' => 'boolean',
        ];
    }

    /**
     * The guide being reviewed.
     *
     * @return BelongsTo<GuideProfile, $this>
     */
    public function guide(): BelongsTo
    {
        return $this->belongsTo(GuideProfile::class, 'guide_profile_id');
    }

    /**
     * The traveller who wrote it.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The request that earns the right to write it.
     *
     * @return BelongsTo<GuideBookingRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(GuideBookingRequest::class, 'guide_booking_request_id');
    }

    /**
     * The review as the guide's page shows it.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'body' => $this->body,
            'author' => $this->author?->toSummaryArray(),
            'created_at' => $this->created_at?->toIso8601String(),
            // The review is shown next to the job it is about, so the
            // reader can see what it was for.
            'service' => $this->request?->service?->title,
            'travel_date' => $this->request?->travel_date?->toDateString(),
        ];
    }
}
