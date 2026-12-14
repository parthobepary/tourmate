<?php

namespace App\Models;

use App\Support\Plans;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a person has paid for, and until when.
 *
 * **The plan is not stored here — the plan lives in
 * `config/plans.php`.** This row records only the things that change:
 * which plan, from when, until when, and whether it has been
 * cancelled. The limits themselves are read from the config, so the
 * price and the limits of a plan cannot drift apart from each other
 * and from the pricing page.
 *
 * **A person has one subscription.** Cancelling does not delete it —
 * the row is the receipt, and the record of what was bought.
 */
#[Fillable([
    'user_id',
    'plan',
    'status',
    'starts_at',
    'ends_at',
    'cancelled_at',
    'provider',
    'provider_reference',
    'payment_failed_at',
    'price',
    'currency',
])]
class Subscription extends Model
{
    /** @use HasFactory<\Database\Factories\SubscriptionFactory> */
    use HasFactory;

    /**
     * The statuses a subscription can be in.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_TRIALING,
        self::STATUS_ACTIVE,
        self::STATUS_GRACE,
        self::STATUS_PAST_DUE,
        self::STATUS_CANCELLED,
        self::STATUS_EXPIRED,
    ];

    /**
     * On the trial. Nothing has been charged.
     */
    public const STATUS_TRIALING = 'trialing';

    /**
     * Paying, or was paying and the period has not run out.
     */
    public const STATUS_ACTIVE = 'active';

    /**
     * A payment failed. The features are still on for a fortnight.
     */
    public const STATUS_GRACE = 'grace';

    /**
     * The grace period ran out and the money still has not come.
     */
    public const STATUS_PAST_DUE = 'past_due';

    /**
     * The person asked to stop. The features stay on until the period
     * they paid for ends.
     */
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The paid period ran out.
     */
    public const STATUS_EXPIRED = 'expired';

    /**
     * The statuses that keep the paid features on.
     *
     * A cancelled subscription is in here, because the person paid for
     * the period that is still running. A past-due one is not, because
     * the grace period has run out and the money has not arrived.
     *
     * @var list<string>
     */
    public const PAID_STATUSES = [
        self::STATUS_TRIALING,
        self::STATUS_ACTIVE,
        self::STATUS_GRACE,
        self::STATUS_CANCELLED,
    ];

    /**
     * The labels the subscription page shows them with.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_TRIALING => 'On the free trial',
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_GRACE => 'Payment failed — you have time to fix it',
            self::STATUS_PAST_DUE => 'Payment overdue',
            self::STATUS_CANCELLED => 'Cancelled — active until the period ends',
            self::STATUS_EXPIRED => 'Expired',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'payment_failed_at' => 'datetime',
            'price' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Every event the provider told us about for this subscription.
     *
     * @return HasMany<BillingEvent, $this>
     */
    public function billingEvents(): HasMany
    {
        return $this->hasMany(BillingEvent::class);
    }

    /**
     * Whether this subscription currently keeps the paid features on.
     */
    public function isPaid(): bool
    {
        if (! in_array($this->status, self::PAID_STATUSES, true)) {
            return false;
        }

        // A cancelled subscription keeps the features until the period
        // the person paid for runs out. After that it is over, whatever
        // the status column still says.
        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Whether the person is inside the grace period.
     */
    public function isInGrace(): bool
    {
        return $this->status === self::STATUS_GRACE;
    }

    /**
     * Whether the person asked to stop.
     */
    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null || $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Whether this is the trial.
     */
    public function isTrialing(): bool
    {
        return $this->status === self::STATUS_TRIALING;
    }

    /**
     * The plan this subscription is on, as the config describes it.
     *
     * A subscription whose plan is not in the config — because the
     * plan was removed from the code, or because the row was written
     * by an older version — falls back to the free plan rather than
     * to nothing. A person must never be left without a plan because
     * of a config change.
     *
     * @return array<string, mixed>
     */
    public function planDefinition(): array
    {
        return Plans::definition($this->plan) ?? Plans::definition(Plans::FREE) ?? [];
    }

    /**
     * The number of days the grace period has left, or null when the
     * subscription is not in grace.
     */
    public function graceDaysRemaining(): ?int
    {
        if (! $this->isInGrace() || $this->payment_failed_at === null) {
            return null;
        }

        $graceDays = (int) config('plans.grace_days', 14);
        $until = $this->payment_failed_at->copy()->addDays($graceDays);

        if ($until->isPast()) {
            return 0;
        }

        return (int) ceil(now()->diffInDays($until, absolute: false));
    }

    /**
     * Narrow a query to the subscriptions that keep the paid features
     * on.
     *
     * @param  Builder<Subscription>  $query
     */
    #[Scope]
    protected function paid(Builder $query): void
    {
        $query->whereIn('status', self::PAID_STATUSES);
    }

    /**
     * The subscription as the page shows it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $plan = Plans::definition($this->plan);

        return [
            'id' => $this->id,
            'plan' => $this->plan,
            'plan_name' => $plan['name'] ?? $this->plan,
            'status' => $this->status,
            'status_label' => self::statusLabels()[$this->status] ?? $this->status,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'is_paid' => $this->isPaid(),
            'is_cancelled' => $this->isCancelled(),
            'is_trialing' => $this->isTrialing(),
            'grace_days_remaining' => $this->graceDaysRemaining(),
            'price' => $this->price,
            'currency' => $this->currency ?? config('plans.currency'),
        ];
    }
}
