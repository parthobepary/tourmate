<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A report about a guide, or a dispute about a job that went wrong.
 *
 * The two are kept apart on purpose. **A report is about the
 * listing** — a guide who is not who they say they are, a profile that
 * is misleading, something that ought not to be on the site. **A dispute
 * is about a job** — the traveller and the guide disagree about what
 * happened.
 *
 * Both land in a moderator's queue.
 */
#[Fillable([
    'guide_profile_id',
    'user_id',
    'reason',
    'note',
    'kind',
    'status',
    'resolution',
    'resolved_by',
    'resolved_at',
])]
class GuideReport extends Model
{
    /**
     * The kinds of report.
     *
     * @var list<string>
     */
    public const KINDS = [
        self::KIND_LISTING,
        self::KIND_DISPUTE,
    ];

    public const KIND_LISTING = 'listing';

    public const KIND_DISPUTE = 'dispute';

    /**
     * The reasons a traveller may pick for a listing report.
     *
     * @var list<string>
     */
    public const REASONS = [
        self::REASON_FAKE_IDENTITY,
        self::REASON_MISLEADING,
        self::REASON_PRICE,
        self::REASON_NOT_RESPONDING,
        self::REASON_UNSAFE,
        self::REASON_SPAM,
        self::REASON_OTHER,
    ];

    public const REASON_FAKE_IDENTITY = 'fake_identity';

    public const REASON_MISLEADING = 'misleading';

    public const REASON_PRICE = 'wrong_price';

    public const REASON_NOT_RESPONDING = 'not_responding';

    public const REASON_UNSAFE = 'unsafe';

    public const REASON_SPAM = 'spam';

    public const REASON_OTHER = 'other';

    /**
     * What a moderator has done about it.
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
     * @return array<string, string>
     */
    public static function reasonLabels(): array
    {
        return [
            self::REASON_FAKE_IDENTITY => 'The guide is not who they say they are',
            self::REASON_MISLEADING => 'The profile is misleading',
            self::REASON_PRICE => 'The price is wrong',
            self::REASON_NOT_RESPONDING => 'They are not responding',
            self::REASON_UNSAFE => 'It was not safe',
            self::REASON_SPAM => 'Spam',
            self::REASON_OTHER => 'Something else',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function kindLabels(): array
    {
        return [
            self::KIND_LISTING => 'About the listing',
            self::KIND_DISPUTE => 'A dispute about a job',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * The guide the report is about.
     *
     * @return BelongsTo<GuideProfile, $this>
     */
    public function guide(): BelongsTo
    {
        return $this->belongsTo(GuideProfile::class, 'guide_profile_id');
    }

    /**
     * The person who made the report.
     *
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The moderator who dealt with it.
     *
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * The report as the moderation queue shows it.
     *
     * @return array<string, mixed>
     */
    public function toModerationArray(): array
    {
        return [
            'id' => $this->id,
            'guide_id' => $this->guide_profile_id,
            'guide_name' => $this->guide?->name,
            'guide_slug' => $this->guide?->slug,
            'kind' => $this->kind,
            'kind_label' => self::kindLabels()[$this->kind] ?? $this->kind,
            'reason' => $this->reason,
            'reason_label' => self::reasonLabels()[$this->reason] ?? $this->reason,
            'note' => $this->note,
            'status' => $this->status,
            'resolution' => $this->resolution,
            'reporter' => $this->reporter?->toSummaryArray(),
            'created_at' => $this->created_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
        ];
    }
}
