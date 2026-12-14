<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A report about an accommodation listing.
 *
 * A traveller may report a listing whose price is wrong, whose details
 * are made up, or which should not be on the site at all. The report
 * lands in a moderator's queue, which is where a listing is approved
 * in the first place.
 */
#[Fillable([
    'accommodation_listing_id',
    'user_id',
    'reason',
    'note',
    'status',
    'resolution',
    'resolved_by',
    'resolved_at',
])]
class AccommodationListingReport extends Model
{
    /**
     * The reasons a traveller may pick.
     *
     * @var list<string>
     */
    public const REASONS = [
        self::REASON_WRONG_PRICE,
        self::REASON_OUTDATED,
        self::REASON_WRONG_DETAILS,
        self::REASON_SPAM,
        self::REASON_OTHER,
    ];

    public const REASON_WRONG_PRICE = 'wrong_price';

    public const REASON_OUTDATED = 'outdated_details';

    public const REASON_WRONG_DETAILS = 'wrong_details';

    public const REASON_SPAM = 'spam';

    public const REASON_OTHER = 'other';

    /**
     * @return array<string, string>
     */
    public static function reasonLabels(): array
    {
        return [
            self::REASON_WRONG_PRICE => 'The price is wrong',
            self::REASON_OUTDATED => 'The details are out of date',
            self::REASON_WRONG_DETAILS => 'The details are wrong',
            self::REASON_SPAM => 'Spam or misleading',
            self::REASON_OTHER => 'Something else',
        ];
    }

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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * The listing the report is about.
     *
     * @return BelongsTo<AccommodationListing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(AccommodationListing::class, 'accommodation_listing_id');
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
            'listing_id' => $this->accommodation_listing_id,
            'listing_name' => $this->listing?->name,
            // The slug, so the queue can link straight to the listing.
            'listing_slug' => $this->listing?->slug,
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
