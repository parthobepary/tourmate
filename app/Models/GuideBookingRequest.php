<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A traveller's request to a guide.
 *
 * **This is a request, not a booking.** There is no payment, no seat
 * inventory and no confirmation from an operator — so the app never
 * says a booking is "confirmed". The status says exactly what has
 * happened, and every change is written to
 * {@see \App\Models\GuideBookingRequestEvent}, so the history of a
 * request can be read back.
 *
 * **The statuses:**
 *
 * - `requested` — the traveller has asked and the guide has not answered.
 * - `accepted` — the guide has said yes. **This is the moment the
 *   traveller may read the guide's contact details.**
 * - `declined` — the guide has said no.
 * - `completed` — the traveller has said the job was done. **Only this
 *   makes the request *completed*, and only a completed request can
 *   earn a review.**
 * - `cancelled` — either side called it off, with a reason.
 */
#[Fillable([
    'guide_profile_id',
    'user_id',
    'tour_plan_id',
    'guide_service_id',
    'travel_date',
    'party_size',
    'message',
    'status',
    'response',
    'responded_at',
    'traveller_response',
    'traveller_responded_at',
    'completed_at',
    'cancelled_at',
    'cancellation_reason',
])]
class GuideBookingRequest extends Model
{
    /** @use HasFactory<\Database\Factories\GuideBookingRequestFactory> */
    use HasFactory;

    /**
     * The states a request may be in.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_ACCEPTED,
        self::STATUS_DECLINED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_REQUESTED => 'Waiting for the guide',
            self::STATUS_ACCEPTED => 'Accepted by the guide',
            self::STATUS_DECLINED => 'Declined by the guide',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'party_size' => 'integer',
            'responded_at' => 'datetime',
            'traveller_responded_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * The guide the request was sent to.
     *
     * @return BelongsTo<GuideProfile, $this>
     */
    public function guide(): BelongsTo
    {
        return $this->belongsTo(GuideProfile::class, 'guide_profile_id');
    }

    /**
     * The traveller who asked.
     *
     * @return BelongsTo<User, $this>
     */
    public function traveller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The trip the request is about, when it is about one.
     *
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class, 'tour_plan_id');
    }

    /**
     * The service the traveller asked about.
     *
     * @return BelongsTo<GuideService, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(GuideService::class, 'guide_service_id');
    }

    /**
     * The record of everything that has happened to this request.
     *
     * @return HasMany<GuideBookingRequestEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(GuideBookingRequestEvent::class)->orderBy('created_at');
    }

    /**
     * The review this request earned, if it earned one.
     *
     * @return HasOne<GuideReview, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(GuideReview::class);
    }

    /**
     * Whether the request has been accepted by the guide.
     *
     * This is the gate on the guide's contact details.
     */
    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    /**
     * Whether the job was actually done.
     *
     * **Only a completed request can earn a review.** A request that
     * was declined, cancelled, or simply never answered is not evidence
     * that the traveller was looked after.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED && $this->completed_at !== null;
    }

    /**
     * Whether this request may still change.
     *
     * A declined, completed or cancelled request is closed. Nothing
     * about it can be changed, so the record stays true.
     */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_REQUESTED, self::STATUS_ACCEPTED], true);
    }

    /**
     * The request as the traveller's list shows it.
     *
     * @return array<string, mixed>
     */
    public function toRequesterArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'status_label' => self::statusLabels()[$this->status] ?? $this->status,
            'travel_date' => $this->travel_date?->toDateString(),
            'party_size' => $this->party_size,
            'message' => $this->message,
            'response' => $this->response,
            'responded_at' => $this->responded_at?->toIso8601String(),
            'traveller_response' => $this->traveller_response,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'service' => $this->service?->title,
            'guide' => $this->guide?->toSearchArray(),
            'tour' => $this->tourPlan ? [
                'id' => $this->tourPlan->id,
                'title' => $this->tourPlan->title,
                'slug' => $this->tourPlan->slug,
            ] : null,
            // Whether the traveller may read the guide's contact details.
            // The answer is decided by the request's status, not by a
            // prop the browser can change.
            'can_see_contact' => $this->isAccepted(),
            'has_review' => $this->review !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * The request as the guide's list shows it.
     *
     * @return array<string, mixed>
     */
    public function toGuideArray(): array
    {
        return [
            ...$this->toRequesterArray(),
            'traveller' => $this->traveller?->toSummaryArray(),
        ];
    }

    /**
     * The request as the record shows it — for a moderator.
     *
     * @return array<string, mixed>
     */
    public function toModerationArray(): array
    {
        return [
            ...$this->toGuideArray(),
            'history' => $this->events
                ->map(fn (GuideBookingRequestEvent $event): array => $event->toArray())
                ->all(),
        ];
    }
}
