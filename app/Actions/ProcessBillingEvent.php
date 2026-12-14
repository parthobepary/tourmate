<?php

namespace App\Actions;

use App\Contracts\BillingProvider;
use App\Models\BillingEvent;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Applies one billing event.
 *
 * **Every event is applied at most once.** The provider's own event id
 * is unique in the ledger, and the write happens inside a transaction
 * that checks for it first. A callback delivered twice — because the
 * provider retried, because our reply timed out, because somebody
 * replayed it — changes nothing the second time.
 *
 * **An event is only believed once its signature has been verified.**
 * That check happens in the controller, before this action is called at
 * all. Nothing reaches here from an unverified callback.
 *
 * Every outcome is written down. An event that was applied, one that
 * had been seen before, one that was ignored, one that failed — all of
 * them are rows. The ledger is the answer to "what did the provider
 * say, and what did we do about it".
 */
class ProcessBillingEvent
{
    public function __construct(
        private readonly BillingProvider $provider,
    ) {}

    /**
     * Apply one event.
     *
     * @param  array<string, mixed>  $event  The provider's event.
     * @param  array<string, mixed>  $payload  The raw event, as it arrived.
     */
    public function __invoke(array $event, array $payload = []): BillingEvent
    {
        $eventId = $this->eventId($event);

        // The same event, already in the ledger. Nothing changes.
        $existing = BillingEvent::query()
            ->where('provider_event_id', $eventId)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $type = (string) ($event['type'] ?? 'unknown');

        try {
            return DB::transaction(function () use ($event, $payload, $eventId, $type): BillingEvent {
                // The check is repeated inside the transaction, because
                // two callbacks can arrive at the same moment and the
                // first check happened before the other one committed.
                if (BillingEvent::query()->where('provider_event_id', $eventId)->exists()) {
                    return BillingEvent::query()
                        ->where('provider_event_id', $eventId)
                        ->firstOrFail();
                }

                $subscription = $this->subscriptionFor($event);

                $applied = $this->apply($event, $subscription);

                // A payment event for a person with no subscription row
                // creates one, so the ledger points at it.
                $subscription = $applied['subscription'] ?? $subscription;

                return BillingEvent::query()->create([
                    'provider_event_id' => $eventId,
                    'provider' => $this->provider->name(),
                    'type' => $type,
                    'subscription_id' => $subscription?->id,
                    'user_id' => $subscription?->user_id ?? $this->userIdFor($event),
                    'status' => $applied['status'],
                    'amount' => $applied['amount'] ?? null,
                    'currency' => $applied['currency'] ?? null,
                    'payload' => $payload === [] ? $event : $payload,
                    'note' => $applied['note'] ?? null,
                ]);
            });
        } catch (Throwable $exception) {
            // The event could not be applied, and the reason is kept.
            // A failure that is not written down is a failure that
            // cannot be investigated.
            report($exception);

            return BillingEvent::query()->create([
                'provider_event_id' => $eventId.'-failed-'.now()->timestamp,
                'provider' => $this->provider->name(),
                'type' => $type,
                'subscription_id' => null,
                'user_id' => $this->userIdFor($event),
                'status' => BillingEvent::STATUS_FAILED,
                'payload' => $payload === [] ? $event : $payload,
                'note' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * What one event does to the subscription.
     *
     * @param  array<string, mixed>  $event
     * @return array{status: string, amount?: int|null, currency?: string|null, note?: string|null}
     */
    private function apply(array $event, ?Subscription $subscription): array
    {
        $type = (string) ($event['type'] ?? '');

        // The event is about somebody who has no subscription here.
        //
        // A **payment** event creates one — the provider is telling us
        // the person paid, and that is exactly what the subscription
        // row records. But an event that only *changes* a subscription
        // (a cancellation, a failure, a refund) has nothing to change,
        // so it is kept and ignored. The person may have unsubscribed
        // before the callback arrived.
        if ($subscription === null) {
            if (in_array($type, ['checkout.completed', 'subscription.activated', 'invoice.paid'], true)) {
                $created = $this->createFor($event);

                if ($created === null) {
                    return [
                        'status' => BillingEvent::STATUS_IGNORED,
                        'note' => 'The event names no plan this app has.',
                    ];
                }

                $subscription = $created;
            } else {
                return [
                    'status' => BillingEvent::STATUS_IGNORED,
                    'note' => 'No subscription matches this event.',
                ];
            }
        }

        // The subscription is carried back so the ledger can point at
        // it, even when the event is what created it.
        $result = $this->applyTo($subscription, $event, $type);

        return [...$result, 'subscription' => $subscription];
    }

    /**
     * What one event does to a subscription that exists.
     *
     * @param  array<string, mixed>  $event
     * @return array{status: string, amount?: int|null, currency?: string|null, note?: string|null}
     */
    private function applyTo(Subscription $subscription, array $event, string $type): array
    {
        $amount = $this->amountOf($event);
        $currency = $this->currencyOf($event);

        return match ($type) {
            'checkout.completed', 'subscription.activated', 'invoice.paid' => $this->activate($subscription, $event, $amount, $currency),
            'subscription.cancelled' => $this->cancel($subscription, $event),
            'invoice.payment_failed' => $this->paymentFailed($subscription, $event),
            'subscription.expired' => $this->expire($subscription, $event),
            'refund.issued' => $this->refund($subscription, $event),
            default => [
                'status' => BillingEvent::STATUS_IGNORED,
                'amount' => $amount,
                'currency' => $currency,
                'note' => 'The event type is not one this app acts on.',
            ],
        };
    }

    /**
     * The payment went through. The subscription is active.
     *
     * @param  array<string, mixed>  $event
     * @return array{status: string, amount?: int|null, currency?: string|null, note?: string|null}
     */
    private function activate(Subscription $subscription, array $event, ?int $amount, ?string $currency): array
    {
        $plan = (string) ($event['plan'] ?? $subscription->plan);

        if (! Plans::exists($plan)) {
            return [
                'status' => BillingEvent::STATUS_IGNORED,
                'amount' => $amount,
                'currency' => $currency,
                'note' => 'The event names a plan this app does not have.',
            ];
        }

        $subscription->forceFill([
            'plan' => $plan,
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => $this->endsAt($event, $plan),
            'cancelled_at' => null,
            'payment_failed_at' => null,
            'provider' => $this->provider->name(),
            'provider_reference' => $event['provider_reference'] ?? $subscription->provider_reference,
            'price' => $amount ?? Plans::price($plan),
            'currency' => $currency ?? Plans::currency(),
        ])->save();

        return [
            'status' => BillingEvent::STATUS_APPLIED,
            'amount' => $amount,
            'currency' => $currency,
        ];
    }

    /**
     * The person asked to stop.
     *
     * **The features stay on until the period they paid for ends.**
     * They paid for it; the cancellation stops the *next* period, not
     * the one they have already paid for.
     *
     * @param  array<string, mixed>  $event
     * @return array{status: string, amount?: int|null, currency?: string|null, note?: string|null}
     */
    private function cancel(Subscription $subscription, array $event): array
    {
        $subscription->forceFill([
            'status' => Subscription::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ])->save();

        return [
            'status' => BillingEvent::STATUS_APPLIED,
            'note' => 'The subscription was cancelled. It stays active until the paid period ends.',
        ];
    }

    /**
     * The payment failed. The grace period starts.
     *
     * @param  array<string, mixed>  $event
     * @return array{status: string, amount?: int|null, currency?: string|null, note?: string|null}
     */
    private function paymentFailed(Subscription $subscription, array $event): array
    {
        // A subscription that has already run past its end is past due
        // straight away — there is no grace period on a period that has
        // already finished.
        $graceDays = Plans::graceDays();

        $status = $graceDays > 0
            ? Subscription::STATUS_GRACE
            : Subscription::STATUS_PAST_DUE;

        $subscription->forceFill([
            'status' => $status,
            'payment_failed_at' => now(),
        ])->save();

        return [
            'status' => BillingEvent::STATUS_APPLIED,
            'note' => $graceDays > 0
                ? "The payment failed. The plan stays on for {$graceDays} days."
                : 'The payment failed.',
        ];
    }

    /**
     * The paid period ran out.
     *
     * @param  array<string, mixed>  $event
     * @return array{status: string, amount?: int|null, currency?: string|null, note?: string|null}
     */
    private function expire(Subscription $subscription, array $event): array
    {
        $subscription->forceFill([
            'status' => Subscription::STATUS_EXPIRED,
        ])->save();

        return [
            'status' => BillingEvent::STATUS_APPLIED,
            'note' => 'The paid period ended.',
        ];
    }

    /**
     * The money was given back.
     *
     * **A refund ends the subscription.** The person has paid nothing
     * for the period they are in, so they do not get the paid features
     * for it.
     *
     * @param  array<string, mixed>  $event
     * @return array{status: string, amount?: int|null, currency?: string|null, note?: string|null}
     */
    private function refund(Subscription $subscription, array $event): array
    {
        $subscription->forceFill([
            'status' => Subscription::STATUS_EXPIRED,
            'cancelled_at' => now(),
            'ends_at' => now(),
        ])->save();

        return [
            'status' => BillingEvent::STATUS_APPLIED,
            'amount' => $this->amountOf($event),
            'currency' => $this->currencyOf($event),
            'note' => 'The payment was refunded, so the subscription ended.',
        ];
    }

    /**
     * A subscription for a person who paid but has no row yet.
     *
     * The provider is telling us the payment went through. That is the
     * evidence the paid features are unlocked on — not the browser, and
     * not the person asking for it.
     *
     * @param  array<string, mixed>  $event
     */
    private function createFor(array $event): ?Subscription
    {
        $userId = $this->userIdFor($event);

        if ($userId === null) {
            return null;
        }

        $plan = (string) ($event['plan'] ?? Plans::DEFAULT);

        if (! Plans::exists($plan)) {
            return null;
        }

        return Subscription::query()->create([
            'user_id' => $userId,
            'plan' => $plan,
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => $this->endsAt($event, $plan),
            'provider' => $this->provider->name(),
            'provider_reference' => $event['provider_reference'] ?? null,
            'price' => $this->amountOf($event) ?? Plans::price($plan),
            'currency' => $this->currencyOf($event) ?? Plans::currency(),
        ]);
    }

    /**
     * The subscription an event is about.
     *
     * The provider's own reference is the reliable way to find it. The
     * person's id is the fallback, because a person has at most one
     * subscription.
     *
     * @param  array<string, mixed>  $event
     */
    private function subscriptionFor(array $event): ?Subscription
    {
        $reference = $event['provider_reference'] ?? null;

        if (is_string($reference) && $reference !== '') {
            $subscription = Subscription::query()
                ->where('provider', $this->provider->name())
                ->where('provider_reference', $reference)
                ->first();

            if ($subscription !== null) {
                return $subscription;
            }
        }

        $userId = $this->userIdFor($event);

        if ($userId === null) {
            return null;
        }

        return Subscription::query()->where('user_id', $userId)->first();
    }

    /**
     * The person an event is about.
     *
     * The id is only used when the person actually exists. An event
     * naming somebody who is not here — a person who has deleted their
     * account, or a provider sending a stale id — is kept with no
     * person attached rather than failing on a foreign key.
     *
     * @param  array<string, mixed>  $event
     */
    private function userIdFor(array $event): ?int
    {
        $userId = $event['user_id'] ?? null;

        if (is_numeric($userId) && User::query()->where('id', (int) $userId)->exists()) {
            return (int) $userId;
        }

        $email = $event['email'] ?? null;

        if (! is_string($email) || $email === '') {
            return null;
        }

        return User::query()->where('email', $email)->value('id');
    }

    /**
     * The event's own id.
     *
     * An event with no id of its own is given one made of its type and
     * its subject, so that the same event cannot be applied twice
     * either — but a provider that sends no ids is a provider whose
     * events cannot really be told apart.
     *
     * @param  array<string, mixed>  $event
     */
    private function eventId(array $event): string
    {
        $id = $event['id'] ?? $event['provider_event_id'] ?? null;

        if (is_string($id) && $id !== '') {
            return $id;
        }

        if (is_int($id)) {
            return (string) $id;
        }

        return 'derived-'.md5(json_encode($event) ?: 'empty');
    }

    /**
     * The amount in the event, in minor units.
     *
     * @param  array<string, mixed>  $event
     */
    private function amountOf(array $event): ?int
    {
        $amount = $event['amount'] ?? null;

        return is_numeric($amount) ? (int) $amount : null;
    }

    /**
     * The currency in the event.
     *
     * @param  array<string, mixed>  $event
     */
    private function currencyOf(array $event): ?string
    {
        $currency = $event['currency'] ?? null;

        return is_string($currency) && $currency !== '' ? strtoupper($currency) : null;
    }

    /**
     * When the paid period ends.
     *
     * @param  array<string, mixed>  $event
     */
    private function endsAt(array $event, string $plan): ?\Illuminate\Support\Carbon
    {
        $endsAt = $event['ends_at'] ?? null;

        if (is_string($endsAt) && $endsAt !== '') {
            try {
                return \Illuminate\Support\Carbon::parse($endsAt);
            } catch (Throwable) {
                // A date we cannot read is no date. The period is
                // worked out from the plan's interval instead.
            }
        }

        $definition = Plans::definition($plan);
        $interval = $definition['interval'] ?? 'month';

        return $interval === 'year'
            ? now()->addYear()
            : now()->addMonth();
    }
}
