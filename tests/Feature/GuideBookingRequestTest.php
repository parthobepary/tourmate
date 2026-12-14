<?php

namespace Tests\Feature;

use App\Models\GuideBookingRequest;
use App\Models\GuideBookingRequestEvent;
use App\Models\GuideProfile;
use App\Models\GuideReview;
use App\Models\GuideService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * A traveller asking a guide to show them around.
 *
 * The rules this file exists to pin down:
 *
 * - **A request is a request, not a booking.** Nothing is charged and
 *   nothing is reserved, so the app never says a booking is confirmed.
 * - **Only the two sides may see a request.** The traveller and the
 *   guide.
 * - **Only the traveller may complete a job and only the traveller may
 *   review it** — and only for a request they completed. A declined,
 *   cancelled or never-answered request earns nothing.
 * - **Every status change is recorded**, so the history of a request
 *   can be read back.
 */
class GuideBookingRequestTest extends TestCase
{
    use RefreshDatabase;

    private function visibleGuide(array $attributes = []): GuideProfile
    {
        return GuideProfile::factory()
            ->approved()
            ->withVerifiedRate()
            ->create($attributes);
    }

    public function test_a_traveller_can_send_a_request(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide();

        $this->actingAs($user)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'I would like to see the tea gardens.', 'party_size' => 2],
        )->assertRedirect();

        $this->assertDatabaseHas('guide_booking_requests', [
            'guide_profile_id' => $guide->id,
            'user_id' => $user->id,
            'status' => GuideBookingRequest::STATUS_REQUESTED,
            'party_size' => 2,
        ]);
    }

    public function test_a_guest_cannot_send_a_request(): void
    {
        $guide = $this->visibleGuide();

        $this->post(route('guides.requests.store', $guide->slug), [
            'message' => 'I would like to see the tea gardens.',
        ])->assertRedirect(route('login'));
    }

    public function test_a_guide_cannot_send_themselves_a_request(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);

        $this->actingAs($owner)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'Hello there.'],
        )->assertRedirect();

        $this->assertDatabaseCount('guide_booking_requests', 0);
    }

    public function test_the_same_traveller_cannot_send_the_same_guide_two_open_requests(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide();

        $this->actingAs($user)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'First ask.'],
        )->assertRedirect();

        $this->actingAs($user)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'Second ask.'],
        )->assertRedirect();

        // One request, not two — otherwise the guide's inbox fills with
        // duplicates.
        $this->assertDatabaseCount('guide_booking_requests', 1);
    }

    public function test_a_service_that_belongs_to_another_guide_is_dropped(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide();
        $otherService = GuideService::factory()->create();

        $this->actingAs($user)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'Hello.', 'guide_service_id' => $otherService->id],
        )->assertRedirect();

        // A browser can send any id, so the server drops the one that
        // does not belong to this guide.
        $this->assertDatabaseHas('guide_booking_requests', [
            'guide_profile_id' => $guide->id,
            'guide_service_id' => null,
        ]);
    }

    public function test_a_request_is_recorded_with_the_change_that_created_it(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide();

        $this->actingAs($user)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'Hello.'],
        )->assertRedirect();

        $request = GuideBookingRequest::query()->firstOrFail();

        $this->assertDatabaseHas('guide_booking_request_events', [
            'guide_booking_request_id' => $request->id,
            'from_status' => null,
            'to_status' => GuideBookingRequest::STATUS_REQUESTED,
        ]);
    }

    public function test_only_the_traveller_and_the_guide_may_see_a_request(): void
    {
        $traveller = User::factory()->create();
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $request = GuideBookingRequest::factory()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->get(route('guides.requests.show', $request->id))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('guides.owner.show', $guide->slug))
            ->assertOk();

        // A stranger may not read it at all.
        $this->actingAs($stranger)
            ->get(route('guides.requests.show', $request->id))
            ->assertForbidden();
    }

    public function test_a_guide_can_accept_a_request(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $request = GuideBookingRequest::factory()->create([
            'guide_profile_id' => $guide->id,
        ]);

        $this->actingAs($owner)->post(
            route('guides.owner.requests.accept', [$guide->slug, $request->id]),
            ['response' => 'Yes, I am free on the 12th.'],
        )->assertRedirect();

        $this->assertDatabaseHas('guide_booking_requests', [
            'id' => $request->id,
            'status' => GuideBookingRequest::STATUS_ACCEPTED,
        ]);
    }

    public function test_a_guide_can_decline_a_request(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $request = GuideBookingRequest::factory()->create([
            'guide_profile_id' => $guide->id,
        ]);

        $this->actingAs($owner)->post(
            route('guides.owner.requests.decline', [$guide->slug, $request->id]),
            ['response' => 'I am away that week.'],
        )->assertRedirect();

        $this->assertDatabaseHas('guide_booking_requests', [
            'id' => $request->id,
            'status' => GuideBookingRequest::STATUS_DECLINED,
        ]);
    }

    public function test_a_traveller_cannot_accept_their_own_request(): void
    {
        $traveller = User::factory()->create();
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $request = GuideBookingRequest::factory()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)->post(
            route('guides.owner.requests.accept', [$guide->slug, $request->id]),
        )->assertForbidden();

        $this->assertDatabaseHas('guide_booking_requests', [
            'id' => $request->id,
            'status' => GuideBookingRequest::STATUS_REQUESTED,
        ]);
    }

    public function test_a_guide_cannot_answer_a_request_addressed_to_somebody_else(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $otherGuide = $this->visibleGuide();
        $request = GuideBookingRequest::factory()->create([
            'guide_profile_id' => $otherGuide->id,
        ]);

        $this->actingAs($owner)->post(
            route('guides.owner.requests.accept', [$guide->slug, $request->id]),
        )->assertNotFound();

        $this->assertDatabaseHas('guide_booking_requests', [
            'id' => $request->id,
            'status' => GuideBookingRequest::STATUS_REQUESTED,
        ]);
    }

    public function test_the_traveller_can_see_the_contact_details_once_the_request_is_accepted(): void
    {
        $traveller = User::factory()->create();
        $owner = User::factory()->create();

        $guide = $this->visibleGuide([
            'user_id' => $owner->id,
            'phone' => '+8801711111111',
            'email' => 'guide@example.com',
        ]);

        $request = GuideBookingRequest::factory()->accepted()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->get(route('guides.requests.show', $request->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('bookingRequest.can_see_contact', true)
            );

        // And the details are on the guide's page now.
        $this->actingAs($traveller)
            ->get(route('guides.show', $guide->slug))
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('contact.phone', '+8801711111111')
            );
    }

    public function test_a_traveller_cannot_see_the_contact_details_while_the_request_is_open(): void
    {
        $traveller = User::factory()->create();
        $owner = User::factory()->create();

        $guide = $this->visibleGuide([
            'user_id' => $owner->id,
            'phone' => '+8801711111111',
        ]);

        $request = GuideBookingRequest::factory()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $traveller->id,
            'status' => GuideBookingRequest::STATUS_REQUESTED,
        ]);

        $this->actingAs($traveller)
            ->get(route('guides.requests.show', $request->id))
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('bookingRequest.can_see_contact', false)
            );
    }

    public function test_the_traveller_can_mark_the_job_as_done(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->accepted()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.complete', $request->id))
            ->assertRedirect();

        $this->assertDatabaseHas('guide_booking_requests', [
            'id' => $request->id,
            'status' => GuideBookingRequest::STATUS_COMPLETED,
        ]);
    }

    public function test_a_guide_cannot_mark_the_job_as_done(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $request = GuideBookingRequest::factory()->accepted()->create([
            'guide_profile_id' => $guide->id,
        ]);

        $this->actingAs($owner)
            ->post(route('guides.requests.complete', $request->id))
            ->assertForbidden();

        $this->assertDatabaseHas('guide_booking_requests', [
            'id' => $request->id,
            'status' => GuideBookingRequest::STATUS_ACCEPTED,
        ]);
    }

    public function test_a_request_that_is_still_waiting_cannot_be_completed(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->create([
            'user_id' => $traveller->id,
            'status' => GuideBookingRequest::STATUS_REQUESTED,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.complete', $request->id))
            ->assertForbidden();
    }

    public function test_a_traveller_can_cancel_a_request_with_a_reason(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->accepted()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.cancel', $request->id), [
                'reason' => 'The dates changed.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_booking_requests', [
            'id' => $request->id,
            'status' => GuideBookingRequest::STATUS_CANCELLED,
            'cancellation_reason' => 'The dates changed.',
        ]);
    }

    public function test_a_traveller_can_review_a_completed_request(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->completed()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.review.store', $request->id), [
                'rating' => 5,
                'body' => 'They knew every path in the hills.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_reviews', [
            'guide_profile_id' => $request->guide_profile_id,
            'user_id' => $traveller->id,
            'guide_booking_request_id' => $request->id,
            'rating' => 5,
        ]);
    }

    public function test_a_review_moves_the_guide_s_average(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->completed()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.review.store', $request->id), [
                'rating' => 4,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('guide_profiles', [
            'id' => $request->guide_profile_id,
            'rating' => 4,
            'rating_count' => 1,
        ]);
    }

    public function test_a_declined_request_earns_no_review(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->declined()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.review.store', $request->id), [
                'rating' => 5,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('guide_reviews', 0);
    }

    public function test_a_cancelled_request_earns_no_review(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->cancelled()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.review.store', $request->id), [
                'rating' => 5,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('guide_reviews', 0);
    }

    public function test_a_guide_cannot_review_themselves(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $request = GuideBookingRequest::factory()->completed()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->post(route('guides.requests.review.store', $request->id), [
                'rating' => 5,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('guide_reviews', 0);
    }

    public function test_one_request_earns_one_review(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->completed()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.review.store', $request->id), ['rating' => 5])
            ->assertRedirect();

        $this->actingAs($traveller)
            ->post(route('guides.requests.review.store', $request->id), ['rating' => 1])
            ->assertForbidden();

        $this->assertDatabaseCount('guide_reviews', 1);
    }

    public function test_a_review_needs_a_rating(): void
    {
        $traveller = User::factory()->create();
        $request = GuideBookingRequest::factory()->completed()->create([
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->post(route('guides.requests.review.store', $request->id), [
                'rating' => 9,
            ])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('guide_reviews', 0);
    }

    public function test_every_status_change_is_recorded(): void
    {
        $traveller = User::factory()->create();
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);

        // The request is sent through the controller, because the first
        // entry of the history — "asked for" — is written there and
        // nowhere else.
        $this->actingAs($traveller)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'Would you show me around?'],
        )->assertRedirect();

        $request = GuideBookingRequest::query()->firstOrFail();

        $this->actingAs($owner)->post(
            route('guides.owner.requests.accept', [$guide->slug, $request->id]),
        )->assertRedirect();

        $this->actingAs($traveller)->post(
            route('guides.requests.complete', $request->id),
        )->assertRedirect();

        // The history reads back: sent, accepted, done.
        $events = GuideBookingRequestEvent::query()
            ->where('guide_booking_request_id', $request->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $events);

        $this->assertSame(
            [
                GuideBookingRequest::STATUS_REQUESTED,
                GuideBookingRequest::STATUS_ACCEPTED,
                GuideBookingRequest::STATUS_COMPLETED,
            ],
            $events->pluck('to_status')->all(),
        );

        $this->assertSame(
            [null, GuideBookingRequest::STATUS_REQUESTED, GuideBookingRequest::STATUS_ACCEPTED],
            $events->pluck('from_status')->all(),
        );
    }

    public function test_the_request_page_shows_its_history(): void
    {
        $traveller = User::factory()->create();
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);

        // Sent through the controller, so the history has its first
        // entry, and then accepted by the guide, so it has a second.
        $this->actingAs($traveller)->post(
            route('guides.requests.store', $guide->slug),
            ['message' => 'Would you show me around?'],
        )->assertRedirect();

        $request = GuideBookingRequest::query()->firstOrFail();

        $this->actingAs($owner)->post(
            route('guides.owner.requests.accept', [$guide->slug, $request->id]),
        )->assertRedirect();

        $this->actingAs($traveller)
            ->get(route('guides.requests.show', $request->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Guides/Requests/Show')
                ->has('history', 2)
                ->where('bookingRequest.status', GuideBookingRequest::STATUS_ACCEPTED)
            );
    }

    public function test_the_travellers_request_list_is_theirs_alone(): void
    {
        $traveller = User::factory()->create();
        $stranger = User::factory()->create();

        GuideBookingRequest::factory()->create(['user_id' => $traveller->id]);
        GuideBookingRequest::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($traveller)
            ->get(route('guides.requests.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Guides/Requests/Index')
                ->has('requests', 1)
            );
    }

    public function test_a_guest_cannot_reach_the_request_list(): void
    {
        $this->get(route('guides.requests.index'))
            ->assertRedirect(route('login'));
    }

    public function test_the_owner_page_lists_the_requests_for_that_guide(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $otherGuide = $this->visibleGuide();

        GuideBookingRequest::factory()->create(['guide_profile_id' => $guide->id]);
        GuideBookingRequest::factory()->create(['guide_profile_id' => $otherGuide->id]);

        $this->actingAs($owner)
            ->get(route('guides.owner.show', $guide->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Guides/Owner/Show')
                ->has('requests', 1)
            );
    }

    public function test_a_guide_cannot_open_another_guides_dashboard(): void
    {
        $owner = User::factory()->create();
        $guide = $this->visibleGuide(['user_id' => $owner->id]);
        $otherGuide = $this->visibleGuide();

        $this->actingAs($owner)
            ->get(route('guides.owner.show', $otherGuide->slug))
            ->assertForbidden();
    }

    public function test_the_review_model_points_at_the_request_that_earned_it(): void
    {
        $review = GuideReview::factory()->create();

        // The link is not nullable, so a review without a completed
        // request cannot exist.
        $this->assertNotNull($review->guide_booking_request_id);
        $this->assertNotNull($review->request);
        $this->assertTrue($review->request->isCompleted());
    }
}
