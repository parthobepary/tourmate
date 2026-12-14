<?php

namespace App\Contracts;

use App\Models\User;

/**
 * A payment provider.
 *
 * **The app does not implement payments itself, and it does not pick a
 * provider on the traveller's behalf.** What it does is define the
 * seam: everything above this interface — the plans, the
 * entitlements, the limits, the webhook — is provider-agnostic, so a
 * provider can be added without touching any of it.
 *
 * The contract has four things:
 *
 * 1. **A checkout.** The person is sent somewhere to pay. The app
 *    never handles a card.
 * 2. **A signature check.** A callback is only believed once the
 *    provider's signature has been verified against the raw body.
 * 3. **An event reader.** The raw body is turned into the events the
 *    app understands.
 * 4. **A cancellation.** The person can stop, and the app is told.
 *
 * The `ManualBillingProvider` — the default — satisfies all four
 * without moving any money. It is what the app runs on until a real
 * provider's terms are known, and it is what the tests run on.
 *
 * @see \App\Billing\ManualBillingProvider
 */
interface BillingProvider
{
    /**
     * The provider's name, as it appears on the billing events.
     */
    public function name(): string;

    /**
     * Whether this provider can take money right now.
     *
     * The pricing page hides the checkout button when this is false,
     * rather than showing a button that fails.
     */
    public function isAvailable(): bool;

    /**
     * Where to send the person to pay.
     *
     * The app does not build this URL from anything the browser sent —
     * the plan, the person and the return address are all ours. The
     * provider's URL is built here, server-side, and the browser only
     * ever receives the finished address.
     *
     * @param  string  $plan  The plan's key.
     * @param  string  $returnUrl  Where to send the person afterwards.
     */
    public function checkoutUrl(User $user, string $plan, string $returnUrl): ?string;

    /**
     * Whether a callback really came from this provider.
     *
     * The signature is checked against the **raw** body, not the
     * decoded one — a provider signs the bytes it sent, and
     * re-encoding a decoded body can change them.
     *
     * @param  string  $payload  The raw request body.
     * @param  array<string, string>  $headers  The request headers.
     */
    public function verifySignature(string $payload, array $headers): bool;

    /**
     * The events in a callback.
     *
     * @param  string  $payload  The raw request body.
     * @return list<array<string, mixed>>
     */
    public function parseEvents(string $payload): array;

    /**
     * Tell the provider to stop the subscription.
     *
     * Returns whether the provider accepted it. A provider that is
     * not configured returns false, and the app falls back to
     * cancelling locally — the person asked to stop, and they stop.
     */
    public function cancel(User $user, ?string $providerReference): bool;
}
