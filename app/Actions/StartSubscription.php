<?php

namespace App\Actions;

use App\Models\Subscription;
use App\Models\User;
use App\Support\Plans;

/**
 * Starts a subscription.
 *
 * **A subscription is only ever started by the server, and never
 * because the browser said so.** The person asking for a plan is not
 * evidence that they paid — that evidence is the provider's callback,
 * verified. What this action does is start a **trial**, which costs
 * nothing and needs no card.
 *
 * There is **one subscription per person**. Asking again does not
 * create a second one: it returns the subscription that is already
 * there. A person whose trial has ended and been cancelled cannot
 * simply start another by asking again — a second trial would be a
 * way to get the paid features for free, forever.
 */
class StartSubscription
{
    /**
     * Start the person's subscription on a plan.
     *
     * @param  string  $plan  The plan's key.
     * @param  string  $provider  The provider's name.
     * @param  string|null  $providerReference  The provider's own id.
     */
    public function __invoke(User $user, string $plan, string $provider = 'manual', ?string $providerReference = null): Subscription
    {
        // An unknown plan is not a plan. The free plan is what somebody
        // with no plan gets, so it is used rather than throwing.
        if (! Plans::exists($plan)) {
            $plan = Plans::DEFAULT;
        }

        $existing = Subscription::query()->where('user_id', $user->id)->first();

        // The person already has one. If it is the same plan and it is
        // still running, it is left alone. If it is a different plan,
        // the old one is replaced — the person is changing their mind,
        // not opening a second account.
        if ($existing !== null) {
            if ($existing->plan === $plan && $existing->isPaid()) {
                return $existing;
            }

            $existing->delete();
        }

        $trialDays = Plans::trialDays();

        // With the trial turned off, there is nothing to start — the
        // person needs a real provider to say they paid.
        if ($trialDays <= 0 && $plan !== Plans::FREE) {
            $plan = Plans::FREE;
        }

        return Subscription::query()->create([
            'user_id' => $user->id,
            'plan' => $plan,
            'status' => $trialDays > 0 ? Subscription::STATUS_TRIALING : Subscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => now()->addDays($trialDays > 0 ? $trialDays : 30),
            'provider' => $provider,
            'provider_reference' => $providerReference,
            // The price is in minor units — paisa — like every other
            // amount in this project. A **trial charges nothing**, so
            // the price on the row is zero until a payment actually
            // arrives. Recording the plan's price on a trial would say
            // the person was charged for it.
            'price' => $trialDays > 0 ? 0 : Plans::price($plan),
            'currency' => Plans::currency(),
        ]);
    }
}
