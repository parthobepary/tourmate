<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class InterestTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_traveller_can_apply_to_a_trip(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/interests", ['message' => 'I can share the bus.'])
            ->assertRedirect(route('tours.show', $tour->slug));

        $this->assertDatabaseHas('interests', [
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
            'message' => 'I can share the bus.',
            'status' => Interest::STATUS_PENDING,
        ]);
    }

    public function test_a_guest_cannot_apply(): void
    {
        $tour = TourPlan::factory()->create();

        $this->post("/tours/{$tour->slug}/interests")
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('interests', 0);
    }

    public function test_the_planner_cannot_apply_to_their_own_trip(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($planner)
            ->post("/tours/{$tour->slug}/interests")
            ->assertRedirect(route('tours.show', $tour->slug));

        $this->assertDatabaseCount('interests', 0);
    }

    public function test_a_traveller_cannot_apply_twice(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/interests");
        $this->actingAs($traveller)->post("/tours/{$tour->slug}/interests");

        $this->assertDatabaseCount('interests', 1);
    }

    public function test_a_traveller_cannot_apply_to_a_closed_trip(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'status' => TourPlan::STATUS_CLOSED,
        ]);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/interests");

        $this->assertDatabaseCount('interests', 0);
    }

    public function test_a_traveller_cannot_apply_to_a_full_trip(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'max_members' => 2,
        ]);

        // Both seats are taken, so there is no room.
        foreach (range(1, 2) as $ignored) {
            Interest::factory()->accepted()->create([
                'tour_plan_id' => $tour->id,
                'user_id' => User::factory()->create()->id,
            ]);
        }

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/interests");

        $this->assertDatabaseCount('interests', 2);
    }

    public function test_the_planner_sees_the_applicant_list(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create(['name' => 'Nabila Rahman']);
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
            'message' => 'Hello there',
        ]);

        $this->actingAs($planner)
            ->get("/tours/{$tour->slug}/interests")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Interests/Index')
                ->has('interests', 1)
                ->where('interests.0.message', 'Hello there')
                ->where('interests.0.applicant.name', 'Nabila Rahman')
                ->where('interests.0.applicant.initials', 'NR')
                ->where('can_respond', true));
    }

    public function test_another_user_cannot_see_the_applicant_list(): void
    {
        $planner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create(['tour_plan_id' => $tour->id]);

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/interests")
            ->assertForbidden();
    }

    public function test_the_planner_can_accept_an_applicant(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($planner)
            ->patch("/interests/{$interest->id}", ['status' => 'accepted'])
            ->assertRedirect(route('interests.index', $tour->slug));

        $this->assertSame(Interest::STATUS_ACCEPTED, $interest->refresh()->status);
        $this->assertNotNull($interest->refresh()->responded_at);
    }

    public function test_the_planner_can_reject_an_applicant(): void
    {
        $planner = User::factory()->create();
        $interest = Interest::factory()->create([
            'tour_plan_id' => TourPlan::factory()->create(['user_id' => $planner->id])->id,
        ]);

        $this->actingAs($planner)
            ->patch("/interests/{$interest->id}", ['status' => 'rejected']);

        $this->assertSame(Interest::STATUS_REJECTED, $interest->refresh()->status);
    }

    public function test_a_stranger_cannot_accept_someone(): void
    {
        $planner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $interest = Interest::factory()->create(['tour_plan_id' => $tour->id]);

        $this->actingAs($stranger)
            ->patch("/interests/{$interest->id}", ['status' => 'accepted'])
            ->assertForbidden();

        $this->assertSame(Interest::STATUS_PENDING, $interest->refresh()->status);
    }

    public function test_the_traveller_cannot_accept_themselves(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $interest = Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->patch("/interests/{$interest->id}", ['status' => 'accepted'])
            ->assertForbidden();
    }

    public function test_an_accepted_traveller_shows_on_the_trip(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create(['name' => 'Nabila Rahman']);
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->accepted()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $this->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->has('members', 1)
                ->where('members.0.name', 'Nabila Rahman'));
    }

    public function test_a_rejected_traveller_does_not_show_on_the_trip(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->rejected()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->has('members', 0));
    }

    public function test_a_pending_applicant_does_not_show_on_the_trip(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('members', 0));
    }

    public function test_the_seat_count_drops_when_someone_is_accepted(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'max_members' => 6,
        ]);

        $this->assertSame(6, $tour->seatsRemaining());

        Interest::factory()->accepted()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->assertSame(5, $tour->fresh()->seatsRemaining());
    }

    public function test_a_trip_closes_automatically_when_it_fills_up(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'max_members' => 2,
            'status' => TourPlan::STATUS_OPEN,
        ]);

        $first = Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($planner)
            ->patch("/interests/{$first->id}", ['status' => 'accepted']);

        // One seat taken of two, so the trip is still open.
        $this->assertSame(TourPlan::STATUS_OPEN, $tour->fresh()->status);

        $second = Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($planner)
            ->patch("/interests/{$second->id}", ['status' => 'accepted']);

        $this->assertSame(TourPlan::STATUS_CLOSED, $tour->fresh()->status);
    }

    public function test_an_applicant_cannot_be_accepted_when_the_trip_is_full(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'max_members' => 2,
        ]);

        // The trip is full, but the second application was sent earlier.
        Interest::factory()->accepted()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        Interest::factory()->accepted()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $late = Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($planner)
            ->patch("/interests/{$late->id}", ['status' => 'accepted']);

        $this->assertSame(Interest::STATUS_PENDING, $late->refresh()->status);
    }

    public function test_a_traveller_can_withdraw_their_application(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->delete("/interests/{$interest->id}")
            ->assertRedirect(route('tours.show', $tour->slug));

        $this->assertDatabaseCount('interests', 0);
    }

    public function test_another_user_cannot_withdraw_someone_elses_application(): void
    {
        $planner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($stranger)
            ->delete("/interests/{$interest->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('interests', 1);
    }

    public function test_the_trip_page_tells_the_traveller_their_application_status(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('my_interest.status', 'pending')
                ->where('can_apply', false));
    }

    public function test_the_dashboard_lists_applications_sent_and_received(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create(['name' => 'Nabila Rahman']);
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($traveller)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('interestsSent', 1)
                ->has('interestsReceived', 0));

        $this->actingAs($planner)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('interestsSent', 0)
                ->has('interestsReceived', 1)
                ->where('interestsReceived.0.applicant.initials', 'NR'));
    }

    public function test_a_guest_cannot_see_the_applicant_list(): void
    {
        $tour = TourPlan::factory()->create();

        $this->get("/tours/{$tour->slug}/interests")
            ->assertRedirect(route('login'));
    }
}
