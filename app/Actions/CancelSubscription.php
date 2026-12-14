<?php

namespace App\Actions;

use App\Contracts\BillingProvider;
use App\Models\Subscription;
use App\Models\User;

/**
 * Stops a subscription.
 *
 * **The person asked to stop, so they stop.** If the provider cannot
 * be told — it is not configured, it is down, it refuses — the
 * subscription is cancelled locally anyway. The alternative — leaving
 * somebody on a plan they asked to leave because a third-party server
 * was unreachable — is worse than the state where the provider thinks
 * the subscription is still running.
 */
class CancelSubscription
{
    public function __invoke(User $user, BillingProvider $provider): ?Subscription
    {
        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->first();

        if ($subscription === null) {
            return null;
        }

        // The provider is told first. If it refuses, the cancellation
        // still happens — the person asked to stop.
        $provider->cancel($user, $subscription->provider_reference);

        $subscription->forceFill([
            'status' => Subscription::STATUS_CANCELLED,
            'cancelled_at' => now(),
            // The paid period is left alone. The person paid for it, and
            // the features stay on until it ends.
        ])->save();

        return $subscription;
    }
}
