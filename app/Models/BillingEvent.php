<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing the billing provider told us about.
 *
 * **Every event is kept, including the ones that failed.** The
 * provider's event id is unique, and that index is what makes the
 * webhook idempotent — the same event delivered twice writes the same
 * key, and the second write is refused rather than applied a second
 * time.
 *
 * The payload is stored exactly as it arrived. It is the evidence, and
 * it is what somebody looks at when they want to know what the
 * provider actually said.
 */
#[Fillable([
    'provider_event_id',
    'provider',
    'type',
    'subscription_id',
    'user_id',
    'status',
    'amount',
    'currency',
    'payload',
    'note',
])]
class BillingEvent extends Model
{
    /** @use HasFactory<\Database\Factories\BillingEventFactory> */
    use HasFactory;

    /**
     * The ways an event can have turned out.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_APPLIED,
        self::STATUS_IGNORED,
        self::STATUS_DUPLICATE,
        self::STATUS_FAILED,
    ];

    /**
     * It was read and it changed something.
     */
    public const STATUS_APPLIED = 'applied';

    /**
     * It was read and it did not apply — an event about somebody
     * else's subscription, or one about a plan we do not have.
     */
    public const STATUS_IGNORED = 'ignored';

    /**
     * It had been seen before. Nothing changed.
     */
    public const STATUS_DUPLICATE = 'duplicate';

    /**
     * It could not be applied. The reason is in the note.
     */
    public const STATUS_FAILED = 'failed';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether this event was the one that changed the subscription.
     */
    public function wasApplied(): bool
    {
        return $this->status === self::STATUS_APPLIED;
    }

    /**
     * Narrow a query to the events that were applied.
     *
     * @param  Builder<BillingEvent>  $query
     */
    #[Scope]
    protected function applied(Builder $query): void
    {
        $query->where('status', self::STATUS_APPLIED);
    }

    /**
     * Narrow a query to one person's events.
     *
     * @param  Builder<BillingEvent>  $query
     */
    #[Scope]
    protected function forUser(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id);
    }

    /**
     * The event as the list shows it.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'provider' => $this->provider,
            'status' => $this->status,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'note' => $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
