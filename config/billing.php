<?php

/*
|--------------------------------------------------------------------------
| Billing
|--------------------------------------------------------------------------
|
| How the app takes money, and how it believes a payment happened.
|
| **The app ships with a provider that moves no money.** The
| business and legal terms — what a refund means, whether the price
| includes tax, what happens when a card fails — are not settled, and
| a checkout that takes a card before they are is worse than no
| checkout. So the default provider starts a free trial and lets an
| administrator grant a plan by hand.
|
| The webhook is real, though. It verifies a signature over the raw
| body, it refuses a callback it cannot verify, and it applies the
| same event only once. Everything above it — the plans, the
| entitlements, the limits — does not know which provider it is
| talking to.
|
| To switch on a real provider, write a second class that implements
| `App\Contracts\BillingProvider` and change the `provider` setting
| below. Nothing else changes.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | The provider
    |--------------------------------------------------------------------------
    |
    | The key of the `BillingProvider` in the container. The manual
    | provider is the default and the only one that ships.
    |
    */

    'provider' => env('BILLING_PROVIDER', 'manual'),

    /*
    |--------------------------------------------------------------------------
    | The shared secret
    |--------------------------------------------------------------------------
    |
    | The secret the callback signature is made with. Without it, the
    | webhook refuses every callback — which is the safe answer, since
    | a callback nobody can verify is a callback anybody can send.
    |
    */

    'secret' => env('BILLING_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | The webhook
    |--------------------------------------------------------------------------
    |
    | How long a failed callback is kept before it is swept away, in
    | days. A callback that could not be verified is evidence, and it
    | is worth keeping for a while — but not forever.
    |
    */

    'keep_failed_days' => 30,

];
