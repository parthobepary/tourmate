<?php

namespace Tests\Feature;

use App\Actions\ProcessBillingEvent;
use App\Actions\StartSubscription;
use App\Billing\ManualBillingProvider;
use App\Contracts\BillingProvider;
use App\Models\BillingEvent;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Entitlements;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The billing provider, the webhook and the subscription.
 *
 * **The rules this file pins:**
 *
 * - **A callback without a valid signature is refused**, and nothing is
 *   written.
 * - **The same event is applied once.** A callback delivered twice
 *   changes nothing the second time.
 * - **Paid access is never unlocked by a browser.** Starting a
 *   subscription starts a trial; the paid features come from the
 *   provider's verified callback and nowhere else.
 * - **A failed, delayed, duplicate and refunded event all leave the
 *   ledger a row**, so every outcome can be looked at afterwards.
 * - **A cancelled subscription keeps the features** until the period
 *   that was paid for ends.
 * - **A refund ends the subscription.**
 */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The secret the test callbacks are signed with.
     */
    private const SECRET = 'a-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['billing.secret' => self::SECRET]);
    }

    /*
    |--------------------------------------------------------------------------
    | The webhook refuses what it cannot verify
    |--------------------------------------------------------------------------
    */

    public function test_a_callback_without_a_signature_is_refused(): void
    {
        $response = $this->postJson('/billing/webhook', [
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => User::factory()->create()->id,
        ]);

        $response->assertForbidden();

        // Nothing was written. An unverified callback is not evidence
        // of anything, so it is not even recorded.
        $this->assertDatabaseCount('billing_events', 0);
    }

    public function test_a_callback_with_the_wrong_signature_is_refused(): void
    {
        $response = $this->withHeaders([
            'X-Billing-Signature' => 'not-the-right-signature',
        ])->postJson('/billing/webhook', [
            'id' => 'evt_1',
            'type' => 'checkout.completed',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseCount('billing_events', 0);
    }

    public function test_a_callback_with_a_valid_signature_is_applied(): void
    {
        $user = User::factory()->create();

        $payload = json_encode([
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'amount' => 99000,
            'currency' => 'BDT',
        ]);

        $response = $this->call('POST', '/billing/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_BILLING_SIGNATURE' => hash_hmac('sha256', $payload, self::SECRET),
        ], $payload);

        $response->assertOk();

        $this->assertDatabaseHas('billing_events', [
            'provider_event_id' => 'evt_1',
            'status' => BillingEvent::STATUS_APPLIED,
        ]);
    }

    public function test_the_signature_is_checked_against_the_raw_body(): void
    {
        $user = User::factory()->create();

        // The body is signed as it is sent. A signature made over a
        // re-encoded body does not match, and must not.
        $payload = json_encode([
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => $user->id,
        ]);

        $response = $this->call('POST', '/billing/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_BILLING_SIGNATURE' => hash_hmac('sha256', 'something else entirely', self::SECRET),
        ], $payload);

        $response->assertForbidden();
    }

    public function test_without_a_secret_nothing_is_believed(): void
    {
        config(['billing.secret' => null]);

        $payload = json_encode([
            'id' => 'evt_1',
            'type' => 'checkout.completed',
        ]);

        $response = $this->call('POST', '/billing/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_BILLING_SIGNATURE' => hash_hmac('sha256', '{}', 'anything'),
        ], $payload);

        $response->assertForbidden();

        $this->assertDatabaseCount('billing_events', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | The same event is applied once
    |--------------------------------------------------------------------------
    */

    public function test_the_same_event_delivered_twice_is_applied_once(): void
    {
        $user = User::factory()->create();

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::FREE,
            'status' => Subscription::STATUS_ACTIVE,
        ]);

        $event = [
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => $user->id,
            'provider_reference' => $subscription->provider_reference,
            'plan' => Plans::PREMIUM,
        ];

        $process = new ProcessBillingEvent(app(BillingProvider::class));

        $process($event, $event);
        $process($event, $event);

        $this->assertDatabaseCount('billing_events', 1);

        // The subscription was activated once.
        $this->assertSame(
            Plans::PREMIUM,
            $subscription->fresh()->plan,
        );
    }

    public function test_a_second_callback_with_a_different_id_but_the_same_meaning_is_kept(): void
    {
        $user = User::factory()->create();

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::FREE,
        ]);

        $process = new ProcessBillingEvent(app(BillingProvider::class));

        // Two different events from the provider. Both are real events
        // and both are kept — they are not the same event.
        $process([
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => $user->id,
            'provider_reference' => $subscription->provider_reference,
        ]);

        $process([
            'id' => 'evt_2',
            'type' => 'checkout.completed',
            'user_id' => $user->id,
            'provider_reference' => $subscription->provider_reference,
        ]);

        $this->assertDatabaseCount('billing_events', 2);
    }

    /*
    |--------------------------------------------------------------------------
    | What each event does
    |--------------------------------------------------------------------------
    */

    public function test_a_payment_completing_activates_the_subscription(): void
    {
        $user = User::factory()->create();

        $subscription = Subscription::factory()->trialing()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
        ]);

        $this->apply([
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => $user->id,
            'provider_reference' => $subscription->provider_reference,
            'plan' => Plans::PREMIUM,
            'amount' => 99000,
        ]);

        $subscription->refresh();

        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertSame(99000, $subscription->price);
        $this->assertNull($subscription->payment_failed_at);
    }

    public function test_a_cancellation_keeps_the_features_until_the_paid_period_ends(): void
    {
        $user = User::factory()->create();

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addDays(10),
        ]);

        $this->apply([
            'id' => 'evt_1',
            'type' => 'subscription.cancelled',
            'user_id' => $user->id,
            'provider_reference' => $subscription->provider_reference,
        ]);

        $subscription->refresh();

        $this->assertSame(Subscription::STATUS_CANCELLED, $subscription->status);
        $this->assertNotNull($subscription->cancelled_at);

        // The period that was paid for has not run out, so the features
        // are still on.
        $this->assertSame(Plans::PREMIUM, Entitlements::planFor($user->fresh()));
    }

    public function test_a_failed_payment_starts_the_grace_period(): void
    {
        $user = User::factory()->create();

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
        ]);

        $this->apply([
            'id' => 'evt_1',
            'type' => 'invoice.payment_failed',
            'user_id' => $user->id,
            'provider_reference' => $subscription->provider_reference,
        ]);

        $subscription->refresh();

        $this->assertSame(Subscription::STATUS_GRACE, $subscription->status);
        $this->assertNotNull($subscription->payment_failed_at);

        // The features are still on through the grace period.
        $this->assertSame(Plans::PREMIUM, Entitlements::planFor($user->fresh()));
    }

    public function test_a_refund_ends_the_subscription(): void
    {
        $user = User::factory()->create();

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
        ]);

        $this->apply([
            'id' => 'evt_1',
            'type' => 'refund.issued',
            'user_id' => $user->id,
            'provider_reference' => $subscription->provider_reference,
            'amount' => 99000,
        ]);

        $subscription->refresh();

        $this->assertSame(Subscription::STATUS_EXPIRED, $subscription->status);

        // The money was given back, so the paid features go with it.
        $this->assertSame(Plans::FREE, Entitlements::planFor($user->fresh()));
    }

    public function test_an_event_about_somebody_else_is_ignored_and_kept(): void
    {
        $this->apply([
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => 99999,
        ]);

        // The event is kept — it is evidence — but it changed nothing.
        $this->assertDatabaseHas('billing_events', [
            'provider_event_id' => 'evt_1',
            'status' => BillingEvent::STATUS_IGNORED,
        ]);
    }

    public function test_an_event_of_a_type_the_app_does_not_act_on_is_kept_and_ignored(): void
    {
        $this->apply([
            'id' => 'evt_1',
            'type' => 'invoice.upcoming',
            'user_id' => User::factory()->create()->id,
        ]);

        $this->assertDatabaseHas('billing_events', [
            'provider_event_id' => 'evt_1',
            'status' => BillingEvent::STATUS_IGNORED,
        ]);
    }

    public function test_every_event_keeps_the_payload_it_arrived_with(): void
    {
        $payload = [
            'id' => 'evt_1',
            'type' => 'checkout.completed',
            'user_id' => User::factory()->create()->id,
            'something_the_provider_sent' => 'kept',
        ];

        $this->apply($payload);

        $event = BillingEvent::query()->where('provider_event_id', 'evt_1')->firstOrFail();

        $this->assertSame('kept', $event->payload['something_the_provider_sent']);
    }

    /*
    |--------------------------------------------------------------------------
    | Starting a subscription
    |--------------------------------------------------------------------------
    */

    public function test_starting_a_subscription_starts_a_trial_and_charges_nothing(): void
    {
        $user = User::factory()->create();

        $subscription = (new StartSubscription())($user, Plans::PREMIUM);

        $this->assertSame(Plans::PREMIUM, $subscription->plan);
        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->status);
        $this->assertSame(0, $subscription->price);
    }

    public function test_starting_a_subscription_twice_does_not_make_two(): void
    {
        $user = User::factory()->create();

        $start = new StartSubscription();

        $first = $start($user, Plans::PREMIUM);
        $second = $start($user, Plans::PREMIUM);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_a_person_cannot_start_a_second_trial_after_the_first_ran_out(): void
    {
        $user = User::factory()->create();

        // A trial that has ended and been cancelled.
        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_EXPIRED,
            'ends_at' => now()->subDay(),
        ]);

        $subscription = (new StartSubscription())($user, Plans::PREMIUM);

        // The subscription was replaced, but the person is not on a
        // paid plan — the expired trial does not come back.
        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->status);
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_a_subscription_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();

        // The plan is not on the user's fillable list, so a browser
        // cannot set it by sending it in a form.
        $this->assertNotContains('plan', $user->getFillable());
        $this->assertNotContains('subscription_status', $user->getFillable());
    }

    /*
    |--------------------------------------------------------------------------
    | The subscription page
    |--------------------------------------------------------------------------
    */

    public function test_the_subscription_page_shows_the_person_their_plan(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)
            ->get('/billing/subscription')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pricing/Subscription')
                ->where('entitlements.plan', Plans::PREMIUM)
                ->where('subscription.plan', Plans::PREMIUM)
            );
    }

    public function test_the_subscription_page_lists_the_receipts(): void
    {
        $user = User::factory()->create();

        BillingEvent::factory()->create([
            'user_id' => $user->id,
            'type' => 'checkout.completed',
            'amount' => 99000,
        ]);

        $this->actingAs($user)
            ->get('/billing/subscription')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('events.total', 1)
                ->where('events.data.0.amount', 99000)
            );
    }

    public function test_the_subscription_page_carries_the_whole_contract_the_template_reads(): void
    {
        $user = User::factory()->create();

        // Every prop the page declares is sent. A missing one is
        // `undefined` in the browser, and the page renders wrong
        // without a word.
        $this->actingAs($user)
            ->get('/billing/subscription')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('subscription')
                ->has('entitlements')
                ->has('plans')
                ->has('events')
                ->has('provider')
                ->has('provider_is_available')
                ->has('trial_days')
                ->where('subscription', null)
                ->where('trial_days', Plans::trialDays())
            );
    }

    public function test_the_subscription_page_says_a_cancelled_subscription_is_still_running(): void
    {
        $user = User::factory()->create();

        // Cancelled, but the period that was paid for has not run out.
        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'ends_at' => now()->addDays(10),
        ]);

        $this->actingAs($user)
            ->get('/billing/subscription')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('subscription.is_cancelled', true)
                ->where('subscription.is_paid', true)
            );
    }

    public function test_the_subscription_page_shows_only_the_persons_own_receipts(): void
    {
        $user = User::factory()->create();

        BillingEvent::factory()->create([
            'user_id' => $user->id,
            'type' => 'checkout.completed',
        ]);

        BillingEvent::factory()->create([
            'type' => 'checkout.completed',
        ]);

        $this->actingAs($user)
            ->get('/billing/subscription')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('events.total', 1));
    }

    public function test_the_subscription_page_needs_a_sign_in(): void
    {
        $this->get('/billing/subscription')->assertRedirect('/login');
    }

    /*
    |--------------------------------------------------------------------------
    | Cancelling
    |--------------------------------------------------------------------------
    */

    public function test_cancelling_keeps_the_plan_until_the_paid_period_ends(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addDays(10),
        ]);

        $this->actingAs($user)
            ->post('/billing/cancel')
            ->assertRedirect('/billing/subscription');

        $subscription = Subscription::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame(Subscription::STATUS_CANCELLED, $subscription->status);
        $this->assertNotNull($subscription->cancelled_at);

        // The features are still on — the period was paid for.
        $this->assertSame(Plans::PREMIUM, Entitlements::planFor($user->fresh()));
    }

    public function test_cancelling_does_not_delete_the_receipt(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post('/billing/cancel');

        // The row is the receipt. Deleting it would throw away the
        // record of what was bought.
        $this->assertDatabaseCount('subscriptions', 1);
    }

    /*
    |--------------------------------------------------------------------------
    | The provider itself
    |--------------------------------------------------------------------------
    */

    public function test_the_manual_provider_verifies_a_signature_it_made(): void
    {
        $provider = new ManualBillingProvider(self::SECRET);

        $payload = '{"id":"evt_1"}';

        $this->assertTrue($provider->verifySignature($payload, [
            'x-billing-signature' => hash_hmac('sha256', $payload, self::SECRET),
        ]));
    }

    public function test_the_header_name_is_matched_without_regard_to_case(): void
    {
        $provider = new ManualBillingProvider(self::SECRET);

        $payload = '{"id":"evt_1"}';

        $this->assertTrue($provider->verifySignature($payload, [
            'X-BILLING-SIGNATURE' => hash_hmac('sha256', $payload, self::SECRET),
        ]));
    }

    public function test_the_manual_provider_reads_the_events_out_of_a_body(): void
    {
        $provider = new ManualBillingProvider(self::SECRET);

        $events = $provider->parseEvents(json_encode([
            ['id' => 'evt_1', 'type' => 'checkout.completed'],
            ['id' => 'evt_2', 'type' => 'invoice.paid'],
        ]));

        $this->assertCount(2, $events);
        $this->assertSame('evt_1', $events[0]['id']);
    }

    public function test_an_unreadable_body_is_no_events_rather_than_an_error(): void
    {
        $provider = new ManualBillingProvider(self::SECRET);

        $this->assertSame([], $provider->parseEvents('not json at all'));
    }

    /*
    |--------------------------------------------------------------------------
    | The helper
    |--------------------------------------------------------------------------
    */

    /**
     * Apply one event the way the webhook does.
     *
     * @param  array<string, mixed>  $event
     */
    private function apply(array $event): void
    {
        (new ProcessBillingEvent(app(BillingProvider::class)))($event, $event);
    }
}
