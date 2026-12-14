<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A report about a post, a comment or a person.
 */
#[Fillable([
    'user_id',
    'travel_post_id',
    'post_comment_id',
    'reported_user_id',
    'tour_plan_id',
    'reason',
    'note',
    'status',
    'resolution',
    'resolved_by',
    'resolved_at',
])]
class PostReport extends Model
{
    /**
     * The reasons a person may pick.
     *
     * @var list<string>
     */
    public const REASONS = [
        self::REASON_SPAM,
        self::REASON_HARASSMENT,
        self::REASON_HATE,
        self::REASON_SEXUAL,
        self::REASON_FALSE,
        self::REASON_OTHER,
    ];

    public const REASON_SPAM = 'spam';

    public const REASON_HARASSMENT = 'harassment';

    public const REASON_HATE = 'hate';

    public const REASON_SEXUAL = 'sexual';

    public const REASON_FALSE = 'false_information';

    public const REASON_OTHER = 'other';

    /**
     * What a moderator has done about the report.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACTED,
        self::STATUS_DISMISSED,
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTED = 'acted';

    public const STATUS_DISMISSED = 'dismissed';

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<TravelPost, $this>
     */
    public function travelPost(): BelongsTo
    {
        return $this->belongsTo(TravelPost::class);
    }

    /**
     * @return BelongsTo<PostComment, $this>
     */
    public function postComment(): BelongsTo
    {
        return $this->belongsTo(PostComment::class);
    }

    /**
     * The person who was reported.
     *
     * @return BelongsTo<User, $this>
     */
    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /**
     * The trip that was reported.
     *
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The moderator who handled it.
     *
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * What was reported, in words.
     */
    public function subject(): string
    {
        if ($this->travel_post_id !== null) {
            return 'post';
        }

        if ($this->post_comment_id !== null) {
            return 'comment';
        }

        if ($this->tour_plan_id !== null) {
            return 'trip';
        }

        return 'user';
    }

    /**
     * @return array<string, mixed>
     */
    public function toModerationArray(): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject(),
            'reason' => $this->reason,
            'note' => $this->note,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'reporter' => $this->reporter?->toSummaryArray(),
            'post' => $this->travelPost === null ? null : [
                'id' => $this->travelPost->id,
                'body' => $this->travelPost->body,
                'author' => $this->travelPost->author?->toSummaryArray(),
            ],
            'comment' => $this->postComment === null ? null : [
                'id' => $this->postComment->id,
                'body' => $this->postComment->body,
                'author' => $this->postComment->author?->toSummaryArray(),
            ],
            'reported_user' => $this->reportedUser?->toSummaryArray(),
            'trip' => $this->tourPlan === null ? null : [
                'id' => $this->tourPlan->id,
                'slug' => $this->tourPlan->slug,
                'title' => $this->tourPlan->title,
                'destination' => $this->tourPlan->destination,
                'planner' => $this->tourPlan->user?->toSummaryArray(),
            ],
        ];
    }
}
