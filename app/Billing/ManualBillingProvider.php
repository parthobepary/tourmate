<?php

namespace App\Billing;

use App\Contracts\BillingProvider;
use App\Models\User;
use App\Support\Plans;

/**
 * The provider that moves no money.
 *
 * **This is the default, and it is honest about what it is.** The
 * app's billing terms — who can be refunded, what happens when a
 * payment fails, whether the price includes tax — are not known yet,
 * and a checkout that takes a card before those are settled is worse
 * than no checkout.
 *
 * So the app ships with a provider that:
 *
 * - shows the pricing page, with the limits, in full;
 * - starts a **trial** on the paid plan, which costs nothing and needs
 *   no card;
 * - verifies the signature on the callback with an HMAC over the raw
 *   body, using a shared secret;
 * - and cancels a subscription locally, without asking anybody.
 *
 * The person's card never touches this app. When a real provider is
 * chosen, a second `BillingProvider` is written and the rest of the
 * app does not change.
 *
 * **There is no admin screen for granting a plan by hand.** Nobody is
 * sold a plan by hand yet, so there is nothing for such a screen to do.
 * A subscription can be started from the console — but a plan that is
 * granted that way is a plan nobody paid for, and the ledger should say
 * so.
 */
class ManualBillingProvider implements BillingProvider
{
    /**
     * The shared secret the callback signature is made with.
     */
    public function __construct(
        private readonly ?string $secret,
    ) {}

    public function name(): string
    {
        return 'manual';
    }

    /**
     * The manual provider is always available.
     *
     * It takes no money, so there is nothing that can fail and no
     * reason to hide the page.
     */
    public function isAvailable(): bool
    {
        return true;
    }

    /**
     * There is nowhere to send the person.
     *
     * The trial is started by the app itself, so the pricing page
     * sends the person back to the app rather than off to a checkout.
     */
    public function checkoutUrl(User $user, string $plan, string $returnUrl): ?string
    {
        return null;
    }

    /**
     * The signature is an HMAC of the raw body, in hex.
     *
     * The header is compared with `hash_equals()`, so a request that
     * tries to guess the secret one character at a time gets no more
     * information than one that guesses it completely wrong.
     */
    public function verifySignature(string $payload, array $headers): bool
    {
        if ($this->secret === null || $this->secret === '') {
            // Without a secret nothing can be verified, so nothing is
            // believed. A callback with no secret configured is
            // refused rather than accepted.
            return false;
        }

        $signature = $this->signatureFrom($headers);

        if ($signature === null) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $this->secret);

        return hash_equals($expected, $signature);
    }

    /**
     * The events in a callback.
     *
     * The body is a JSON object with a `type` and the fields that
     * type needs. An unreadable body is no events rather than an
     * error — the caller records it and moves on.
     *
     * @return list<array<string, mixed>>
     */
    public function parseEvents(string $payload): array
    {
        $decoded = json_decode($payload, true);

        if (! is_array($decoded)) {
            return [];
        }

        // A body may carry a list of events, or a single one.
        $events = isset($decoded[0]) && is_array($decoded[0]) ? $decoded : [$decoded];

        $parsed = [];

        foreach ($events as $event) {
            if (! is_array($event)) {
                continue;
            }

            if (! isset($event['type']) || ! is_string($event['type'])) {
                continue;
            }

            $parsed[] = $event;
        }

        return $parsed;
    }

    /**
     * Nothing to cancel on the provider's side.
     *
     * The app cancels locally instead, which is the right thing: the
     * person asked to stop, and they stop.
     */
    public function cancel(User $user, ?string $providerReference): bool
    {
        return true;
    }

    /**
     * The signature out of the request headers.
     *
     * The header name is looked up without regard to case, because
     * HTTP header names are case-insensitive and a provider that sends
     * `X-Signature` must not be rejected for using a different case
     * from the one we wrote down.
     *
     * @param  array<string, string>  $headers
     */
    private function signatureFrom(array $headers): ?string
    {
        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'x-billing-signature') {
                return $value;
            }
        }

        return null;
    }

    /**
     * The price of a plan, for the trial row.
     */
    public function priceOf(string $plan): int
    {
        return Plans::price($plan);
    }
}
