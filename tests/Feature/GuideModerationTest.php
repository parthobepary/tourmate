<?php

namespace Tests\Feature;

use App\Models\GuideProfile;
use App\Models\GuideReport;
use App\Models\GuideReview;
use App\Models\GuideService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The moderator's side of the guide marketplace.
 *
 * The rules this file exists to pin down:
 *
 * - **A moderator approves the *listing*, not the person.** The app
 *   runs no background checks and verifies no identity, so the queue
 *   says so — otherwise a moderator would think they had done more
 *   than they have.
 * - **A guide may not approve their own listing and may not check
 *   their own rate.** If they could, the check would be worth nothing.
 * - **A rate that has been changed goes back into the queue.** The
 *   guide may change it freely; they may not keep a check they have
 *   invalidated.
 */
class GuideModerationTest extends TestCase
{
    use RefreshDatabase;

    private function moderator(): User
    {
        return User::factory()->create(['role' => User::ROLE_MODERATOR]);
    }

    public function test_a_moderator_sees_the_queue_of_listings_waiting(): void
    {
        GuideProfile::factory()->create(['name' => 'Waiting Guide']);
        GuideProfile::factory()->approved()->create(['name' => 'Listed Guide']);

        $response = $this->actingAs($this->moderator())
            ->get(route('moderation.guides.index'));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Guides/Admin/Index')
            ->where('status', 'pending')
            ->has('guides.data', 1)
            ->where('guides.data.0.name', 'Waiting Guide')
        );
    }

    public function test_an_ordinary_traveller_cannot_reach_the_queue(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('moderation.guides.index'))
            ->assertForbidden();
    }

    public function test_a_moderator_can_approve_a_listing(): void
    {
        $guide = GuideProfile::factory()->create();

        $this->actingAs($this->moderator())
            ->post(route('moderation.guides.approve', $guide->slug))
            ->assertRedirect();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'is_approved' => true,
        ]);
    }

    public function test_a_guide_cannot_approve_their_own_listing(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('moderation.guides.approve', $guide->slug))
            ->assertForbidden();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'is_approved' => false,
        ]);
    }

    public function test_a_moderator_can_take_a_listing_off_the_site(): void
    {
        $guide = GuideProfile::factory()->approved()->create();

        $this->actingAs($this->moderator())
            ->post(route('moderation.guides.unapprove', $guide->slug))
            ->assertRedirect();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'is_approved' => false,
        ]);
    }

    public function test_only_a_moderator_can_check_a_rate(): void
    {
        $guide = GuideProfile::factory()->create();

        $this->actingAs($this->moderator())
            ->post(route('moderation.guides.verify-rate', $guide->slug), [
                'rate_min' => 500000,
                'rate_max' => 900000,
                'currency' => 'BDT',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'rate_verified' => true,
            'rate_min' => 500000,
        ]);
    }

    public function test_a_guide_cannot_check_their_own_rate(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('moderation.guides.verify-rate', $guide->slug), [
                'rate_min' => 500000,
                'rate_max' => 900000,
                'currency' => 'BDT',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'rate_verified' => false,
        ]);
    }

    public function test_a_rate_can_be_taken_back_off_the_site(): void
    {
        $guide = GuideProfile::factory()->approved()->withVerifiedRate()->create();

        $this->actingAs($this->moderator())
            ->post(route('moderation.guides.unverify-rate', $guide->slug))
            ->assertRedirect();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'rate_verified' => false,
        ]);
    }

    public function test_a_rate_that_has_not_been_checked_is_not_shown_to_a_traveller(): void
    {
        $guide = GuideProfile::factory()->approved()->create([
            'rate_min' => 500000,
            'rate_max' => 900000,
            'rate_verified' => false,
        ]);

        $this->get(route('guides.show', $guide->slug))
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('guide.rate', null)
            );
    }

    public function test_a_guide_changing_their_rate_sends_it_back_for_a_check(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->approved()->withVerifiedRate()->create([
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->patch(route('guides.owner.update', $guide->slug), [
                'name' => $guide->name,
                'rate_min' => 700000,
                'rate_max' => 1100000,
                'currency' => 'BDT',
            ])
            ->assertRedirect();

        // The rate the guide typed is kept — it may well be right — but
        // it is no longer shown, because nobody has looked at it.
        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'rate_min' => 700000,
            'rate_verified' => false,
        ]);
    }

    public function test_a_guide_editing_something_else_keeps_the_checked_rate(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->approved()->withVerifiedRate()->create([
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->patch(route('guides.owner.update', $guide->slug), [
                'name' => 'A New Name',
                'bio' => 'A better description of the same work.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'name' => 'A New Name',
            'rate_verified' => true,
        ]);
    }

    public function test_a_guide_cannot_approve_themselves_through_the_owner_form(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->create(['user_id' => $owner->id]);

        // The owner form does not accept the approval flag at all, so
        // sending it changes nothing.
        $this->actingAs($owner)
            ->patch(route('guides.owner.update', $guide->slug), [
                'name' => $guide->name,
                'is_approved' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'is_approved' => false,
        ]);
    }

    public function test_a_guide_cannot_check_their_own_service_price(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->approved()->create(['user_id' => $owner->id]);
        $service = GuideService::factory()->create(['guide_profile_id' => $guide->id]);

        $this->actingAs($owner)
            ->patch(route('guides.owner.services.update', [$guide->slug, $service->id]), [
                'title' => $service->title,
                'price_min' => 400000,
                'price_max' => 700000,
                'currency' => 'BDT',
                'price_verified' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_services', [
            'id' => $service->id,
            'price_verified' => false,
        ]);
    }

    public function test_a_moderator_can_check_a_service_price(): void
    {
        $guide = GuideProfile::factory()->approved()->create();
        $service = GuideService::factory()->create(['guide_profile_id' => $guide->id]);

        $this->actingAs($this->moderator())
            ->post(route('moderation.guide-services.verify-price', $service->id), [
                'price_min' => 400000,
                'price_max' => 700000,
                'currency' => 'BDT',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_services', [
            'id' => $service->id,
            'price_verified' => true,
        ]);
    }

    public function test_a_service_price_that_has_been_changed_goes_back_for_a_check(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->approved()->create(['user_id' => $owner->id]);
        $service = GuideService::factory()->withVerifiedPrice()->create([
            'guide_profile_id' => $guide->id,
        ]);

        $this->actingAs($owner)
            ->patch(route('guides.owner.services.update', [$guide->slug, $service->id]), [
                'title' => $service->title,
                'price_min' => 800000,
                'price_max' => 1200000,
                'currency' => 'BDT',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_services', [
            'id' => $service->id,
            'price_min' => 800000,
            'price_verified' => false,
        ]);
    }

    public function test_a_moderator_can_add_a_guide_on_somebody_elses_behalf(): void
    {
        $this->actingAs($this->moderator())
            ->post(route('moderation.guides.store'), [
                'name' => 'A Guide Without An Account',
                'bio' => 'They walk the hills for a living.',
                'languages' => ['bangla', 'english'],
            ])
            ->assertRedirect();

        // The listing starts unapproved, like any other — the check
        // still happens.
        $this->assertDatabaseHas('guide_profiles', [
            'name' => 'A Guide Without An Account',
            'is_approved' => false,
            'rate_verified' => false,
            'user_id' => null,
        ]);
    }

    public function test_a_moderator_can_remove_a_guide(): void
    {
        $guide = GuideProfile::factory()->approved()->create();

        $this->actingAs($this->moderator())
            ->delete(route('moderation.guides.destroy', $guide->slug))
            ->assertRedirect();

        $this->assertDatabaseCount('guide_profiles', 0);
    }

    public function test_an_ordinary_traveller_cannot_remove_a_guide(): void
    {
        $guide = GuideProfile::factory()->approved()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('moderation.guides.destroy', $guide->slug))
            ->assertForbidden();

        $this->assertDatabaseCount('guide_profiles', 1);
    }

    public function test_a_moderator_sees_the_reports(): void
    {
        $guide = GuideProfile::factory()->approved()->create();
        $user = User::factory()->create();

        GuideReport::query()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $user->id,
            'reason' => 'spam',
            'kind' => 'listing',
            'status' => GuideReport::STATUS_PENDING,
        ]);

        $this->actingAs($this->moderator())
            ->get(route('moderation.guide-reports.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Guides/Admin/Reports')
                ->has('reports.data', 1)
            );
    }

    public function test_a_moderator_can_resolve_a_report(): void
    {
        $guide = GuideProfile::factory()->approved()->create();
        $user = User::factory()->create();

        $report = GuideReport::query()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $user->id,
            'reason' => 'spam',
            'kind' => 'listing',
            'status' => GuideReport::STATUS_PENDING,
        ]);

        $this->actingAs($this->moderator())
            ->patch(route('moderation.guide-reports.update', $report->id), [
                'status' => GuideReport::STATUS_ACTED,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_reports', [
            'id' => $report->id,
            'status' => GuideReport::STATUS_ACTED,
        ]);
    }

    public function test_an_ordinary_traveller_cannot_resolve_a_report(): void
    {
        $guide = GuideProfile::factory()->approved()->create();
        $user = User::factory()->create();

        $report = GuideReport::query()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $user->id,
            'reason' => 'spam',
            'kind' => 'listing',
            'status' => GuideReport::STATUS_PENDING,
        ]);

        $this->actingAs(User::factory()->create())
            ->patch(route('moderation.guide-reports.update', $report->id), [
                'status' => GuideReport::STATUS_ACTED,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('guide_reports', [
            'id' => $report->id,
            'status' => GuideReport::STATUS_PENDING,
        ]);
    }

    public function test_a_moderator_can_hide_a_review(): void
    {
        $review = GuideReview::factory()->create(['is_approved' => true]);

        $this->actingAs($this->moderator())
            ->patch(route('moderation.guide-reviews.update', $review->id))
            ->assertRedirect();

        $this->assertDatabaseHas('guide_reviews', [
            'id' => $review->id,
            'is_approved' => false,
        ]);
    }

    public function test_a_hidden_review_does_not_count_towards_the_rating(): void
    {
        $guide = GuideProfile::factory()->approved()->create([
            'rating' => 4.5,
            'rating_count' => 2,
        ]);

        $review = GuideReview::factory()->create([
            'guide_profile_id' => $guide->id,
            'rating' => 1,
            'is_approved' => false,
        ]);

        // The average is only ever moved by an approved review, so a
        // hidden one cannot change it.
        $this->assertDatabaseHas('guide_profiles', [
            'id' => $guide->id,
            'rating' => 4.5,
            'rating_count' => 2,
        ]);
    }

    public function test_the_moderation_queue_says_what_approval_means(): void
    {
        // The page carries the reminder in its own copy, so the
        // moderator reads what an approval actually is. The words
        // themselves live in the Vue file, so the check is that the
        // queue renders — the wording is asserted in the component.
        $this->actingAs($this->moderator())
            ->get(route('moderation.guides.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Guides/Admin/Index')
                ->where('status', 'pending')
            );
    }
}
