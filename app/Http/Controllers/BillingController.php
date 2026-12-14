<?php

namespace App\Http\Controllers;

use App\Actions\CancelSubscription;
use App\Actions\ProcessBillingEvent;
use App\Actions\StartSubscription;
use App\Contracts\BillingProvider;
use App\Models\BillingEvent;
use App\Models\Subscription;
use App\Support\Entitlements;
use App\Support\Plans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The pricing page, the person's subscription, and the webhook.
 */
class BillingController extends Controller
{
    public function __construct(
        private readonly BillingProvider $provider,
    ) {}

    /**
     * The pricing page.
     *
     * It shows every plan, the limits each one carries, and where the
     * person stands. The limits come from the same config the server
     * enforces them from, so the page cannot promise more than the
     * check allows.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Pricing/Index', [
            'plans' => Plans::toPricingArray(),
            'currency' => Plans::currency(),
            'trial_days' => Plans::trialDays(),
            'grace_days' => Plans::graceDays(),
            'provider' => $this->provider->name(),
            // The provider that takes no money still has a trial to
            // offer, so the button says "start the trial" rather than
            // "subscribe".
            'provider_is_available' => $this->provider->isAvailable(),
            'entitlements' => $user === null ? null : Entitlements::toArray($user),
        ]);
    }

    /**
     * The person's own subscription page.
     *
     * The receipts are here: every billing event about the person, so
     * they can see what they were charged and when.
     */
    public function subscription(Request $request): Response
    {
        $user = $request->user();

        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->first();

        $events = BillingEvent::query()
            ->forUser($user)
            ->paginate(20);

        return Inertia::render('Pricing/Subscription', [
            'subscription' => $subscription?->toArray(),
            'entitlements' => Entitlements::toArray($user),
            'plans' => Plans::toPricingArray(),
            'events' => $events,
            'provider' => $this->provider->name(),
            'provider_is_available' => $this->provider->isAvailable(),
            'trial_days' => Plans::trialDays(),
        ]);
    }

    /**
     * Start a subscription on a plan.
     *
     * **This is a trial, not a payment.** Nothing is charged here, and
     * nothing about a person's paid access is unlocked by this
     * request — the paid access comes from the provider's verified
     * callback and nowhere else.
     */
    public function subscribe(Request $request, StartSubscription $startSubscription): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:'.implode(',', Plans::order())],
        ]);

        $plan = $validated['plan'];

        $subscription = $startSubscription(
            $request->user(),
            $plan,
            $this->provider->name(),
        );

        return Redirect::route('billing.subscription')->with('success', match ($subscription->status) {
            Subscription::STATUS_TRIALING => sprintf(
                'You are on the %s trial. Nothing has been charged.',
                Plans::definition($plan)['name'] ?? $plan,
            ),
            default => sprintf('You are on the %s plan.', Plans::definition($plan)['name'] ?? $plan),
        });
    }

    /**
     * Stop the subscription.
     *
     * **The plan stays on until the period that has been paid for
     * ends.** The person is told that, in as many words.
     */
    public function cancel(Request $request, CancelSubscription $cancelSubscription): RedirectResponse
    {
        $cancelSubscription($request->user(), $this->provider);

        return Redirect::route('billing.subscription')->with(
            'success',
            'Your subscription has been cancelled. Your plan stays on until the period you have paid for ends.',
        );
    }

    /**
     * The webhook.
     *
     * **The signature is checked before the body is even read.** A
     * callback that cannot be verified is refused with a 403 and
     * nothing is written — not even a row saying it was refused,
     * because an unverified callback is not evidence of anything.
     *
     * The answer is a 200 once the events have been applied, whether or
     * not they changed anything. A provider that retries on a non-200
     * would send the same event again and again, and the idempotency
     * would save us — but there is no reason to make it do that.
     */
    public function webhook(Request $request, ProcessBillingEvent $processEvent): JsonResponse
    {
        $payload = $request->getContent();

        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            $headers[$name] = (string) (is_array($values) ? ($values[0] ?? '') : $values);
        }

        if (! $this->provider->verifySignature($payload, $headers)) {
            return response()->json([
                'error' => 'The signature did not match.',
            ], 403);
        }

        $events = $this->provider->parseEvents($payload);

        foreach ($events as $event) {
            $processEvent($event, $event);
        }

        return response()->json([
            'ok' => true,
            'applied' => count($events),
        ]);
    }
}
