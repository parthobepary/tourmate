<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\TourPlan;
use App\Models\User;
use App\Support\Entitlements;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The plans, the entitlements and the limits.
 *
 * **The rules this file pins:**
 *
 * - **The limits are enforced on the server.** A browser that never
 *   loads the pricing page gains nothing.
 * - **A person with no subscription is on the free plan.** A missing
 *   subscription must never mean "no plan".
 * - **A cancelled subscription keeps the paid features** until the
 *   period that was paid for ends.
 * - **A payment that failed keeps the features** through the grace
 *   period, and loses them after it.
 * - **A plan that is not in the config falls back to the free plan.**
 * - **The page cannot promise more than the check allows** — the
 *   pricing page and the enforcement read the same limits.
 */
class PlanTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | The plan a person is on
    |--------------------------------------------------------------------------
    */

    public function test_a_person_with_no_subscription_is_on_the_free_plan(): void
    {
        $user = User::factory()->create();

        $this->assertSame(Plans::FREE, Entitlements::planFor($user));
        $this->assertFalse(Entitlements::isPremium($user));
    }

    public function test_a_person_with_an_active_subscription_is_on_the_paid_plan(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertSame(Plans::PREMIUM, Entitlements::planFor($user));
        $this->assertTrue(Entitlements::isPremium($user));
    }

    public function test_a_subscription_on_a_plan_the_app_does_not_have_falls_back_to_the_free_plan(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => 'a-plan-that-was-removed',
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertSame(Plans::FREE, Entitlements::planFor($user));
    }

    public function test_a_cancelled_subscription_keeps_the_features_until_the_period_ends(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->cancelled()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            // The paid period has not run out.
            'ends_at' => now()->addDays(20),
        ]);

        $this->assertSame(Plans::PREMIUM, Entitlements::planFor($user));
    }

    public function test_a_cancelled_subscription_loses_the_features_when_the_period_ends(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_CANCELLED,
            'cancelled_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);

        $this->assertSame(Plans::FREE, Entitlements::planFor($user));
    }

    public function test_a_payment_that_failed_keeps_the_features_through_the_grace_period(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->inGrace()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertSame(Plans::PREMIUM, Entitlements::planFor($user));
    }

    public function test_a_payment_that_failed_past_the_grace_period_loses_the_features(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->pastDue()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
        ]);

        $this->assertSame(Plans::FREE, Entitlements::planFor($user));
    }

    public function test_a_subscription_that_has_expired_loses_the_features(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->expired()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
        ]);

        $this->assertSame(Plans::FREE, Entitlements::planFor($user));
    }

    /*
    |--------------------------------------------------------------------------
    | The limits
    |--------------------------------------------------------------------------
    */

    public function test_the_free_plan_limits_the_number_of_trips(): void
    {
        $user = User::factory()->create();

        $limit = (int) Plans::limit(Plans::FREE, 'trips');

        $this->assertTrue(Entitlements::allows($user, 'trips', $limit - 1));
        $this->assertFalse(Entitlements::allows($user, 'trips', $limit));
    }

    public function test_the_premium_plan_has_no_limit_on_trips(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertTrue(Entitlements::allows($user, 'trips', 1000));
    }

    public function test_a_limit_of_zero_and_no_limit_are_not_the_same_thing(): void
    {
        $user = User::factory()->create();

        // `null` is "no limit" and `0` is "not on this plan". They must
        // not be confused, or a feature that is off would look like one
        // that is unlimited.
        $this->assertNull(Plans::limit(Plans::PREMIUM, 'trips'));
        $this->assertNotSame(0, Plans::limit(Plans::PREMIUM, 'trips'));
    }

    public function test_the_message_never_tells_somebody_on_premium_to_upgrade(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $message = Entitlements::limitMessage($user, 'photos_per_trip', 30);

        $this->assertStringNotContainsString('Premium', $message);
        $this->assertStringContainsString('30', $message);
    }

    public function test_the_message_on_the_free_plan_says_what_to_do(): void
    {
        $user = User::factory()->create();

        $message = Entitlements::limitMessage($user, 'trips', 3);

        $this->assertStringContainsString('Free', $message);
        $this->assertStringContainsString('3', $message);
    }

    /*
    |--------------------------------------------------------------------------
    | The limits are enforced on the server
    |--------------------------------------------------------------------------
    */

    public function test_a_trip_is_refused_when_the_person_has_used_their_free_trips(): void
    {
        $user = User::factory()->create();

        $limit = (int) Plans::limit(Plans::FREE, 'trips');

        TourPlan::factory()->count($limit)->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/tours', $this->payload())
            ->assertSessionHas('error');

        // The trip was not created. A refused request leaves nothing
        // behind.
        $this->assertDatabaseCount('tour_plans', $limit);
    }

    public function test_a_trip_is_allowed_under_the_limit(): void
    {
        $user = User::factory()->create();

        $limit = (int) Plans::limit(Plans::FREE, 'trips');

        TourPlan::factory()->count($limit - 1)->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/tours', $this->payload())
            ->assertRedirect();

        $this->assertDatabaseCount('tour_plans', $limit);
    }

    public function test_a_premium_person_may_post_more_trips_than_the_free_allowance(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $limit = (int) Plans::limit(Plans::FREE, 'trips');

        TourPlan::factory()->count($limit)->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/tours', $this->payload())
            ->assertRedirect();

        $this->assertDatabaseCount('tour_plans', $limit + 1);
    }

    public function test_the_traveller_limit_is_capped_by_the_plan(): void
    {
        $user = User::factory()->create();

        $allowance = (int) Plans::limit(Plans::FREE, 'travellers_per_trip');

        $this->actingAs($user)
            ->post('/tours', $this->payload(['max_members' => $allowance + 10]))
            ->assertRedirect();

        // The number the browser asked for was brought down to what the
        // plan allows.
        $this->assertDatabaseHas('tour_plans', [
            'user_id' => $user->id,
            'max_members' => $allowance,
        ]);
    }

    public function test_a_premium_person_may_have_a_bigger_trip(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $members = 25;

        $this->actingAs($user)
            ->post('/tours', $this->payload(['max_members' => $members]))
            ->assertRedirect();

        $this->assertDatabaseHas('tour_plans', [
            'user_id' => $user->id,
            'max_members' => $members,
        ]);
    }

    public function test_a_group_size_the_app_itself_refuses_is_still_refused(): void
    {
        $user = User::factory()->create();

        // The plan clamp must not quietly turn a number the validator
        // would refuse into a valid one. Thirty-one members is a
        // mistake worth telling the person about.
        $this->actingAs($user)
            ->post('/tours', $this->payload(['max_members' => 31]))
            ->assertSessionHasErrors('max_members');
    }

    /*
    |--------------------------------------------------------------------------
    | The page and the check agree
    |--------------------------------------------------------------------------
    */

    public function test_the_pricing_page_shows_every_plan(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pricing/Index')
                ->has('plans')
                ->where('plans.0.key', Plans::FREE)
                ->where('plans.1.key', Plans::PREMIUM)
            );
    }

    public function test_the_pricing_page_shows_the_limits_the_server_enforces(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('plans.0.limits.trips', Plans::limit(Plans::FREE, 'trips'))
                ->where('plans.1.limits.trips', Plans::limit(Plans::PREMIUM, 'trips'))
            );
    }

    public function test_the_pricing_page_shows_the_prices_in_minor_units(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('plans.1.price', Plans::price(Plans::PREMIUM))
                ->where('plans.1.price', 99000)
            );
    }

    public function test_the_pricing_page_tells_a_signed_in_person_where_they_stand(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->create([
            'user_id' => $user->id,
            'plan' => Plans::PREMIUM,
            'status' => Subscription::STATUS_ACTIVE,
            'ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)
            ->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('entitlements.plan', Plans::PREMIUM)
                ->where('entitlements.is_premium', true)
            );
    }

    public function test_a_guest_sees_the_plans_without_any_entitlements(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('entitlements', null)
            );
    }

    public function test_the_pricing_page_carries_the_whole_contract_the_template_reads(): void
    {
        // Every prop the page declares is sent. A missing one is
        // `undefined` in the browser and the page renders wrong
        // without a word — so the shape is pinned here.
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('plans')
                ->has('currency')
                ->has('trial_days')
                ->has('grace_days')
                ->has('provider')
                ->has('provider_is_available')
                ->has('entitlements')
                ->where('currency', Plans::currency())
                ->where('trial_days', Plans::trialDays())
                ->where('grace_days', Plans::graceDays())
            );
    }

    public function test_the_pricing_page_says_a_plan_is_free_when_it_is(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('plans.0.is_free', true)
                ->where('plans.1.is_free', false)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | The plan config itself
    |--------------------------------------------------------------------------
    */

    public function test_every_plan_in_the_config_has_a_name_and_a_price(): void
    {
        foreach (Plans::all() as $key => $plan) {
            $this->assertArrayHasKey('name', $plan, "The plan {$key} has no name.");
            $this->assertArrayHasKey('price', $plan, "The plan {$key} has no price.");
            $this->assertArrayHasKey('limits', $plan, "The plan {$key} has no limits.");
        }
    }

    public function test_every_plan_in_the_order_exists(): void
    {
        foreach (Plans::order() as $key) {
            $this->assertTrue(Plans::exists($key), "The order names a plan that does not exist: {$key}.");
        }
    }

    public function test_the_price_of_a_plan_is_an_amount_in_minor_units(): void
    {
        // Nine hundred and ninety taka is ninety-nine thousand paisa.
        $this->assertSame(99000, Plans::price(Plans::PREMIUM));
        $this->assertSame(0, Plans::price(Plans::FREE));
    }

    public function test_a_plan_that_does_not_exist_has_no_limits(): void
    {
        $this->assertNull(Plans::definition('no-such-plan'));
        $this->assertSame([], Plans::limits('no-such-plan'));
        $this->assertNull(Plans::limit('no-such-plan', 'trips'));
    }

    /**
     * The fields a trip needs.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'A trip to the hills',
            'destination' => 'Bandarban',
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeek()->addDays(2)->toDateString(),
            'max_members' => 6,
            ...$overrides,
        ];
    }
}
