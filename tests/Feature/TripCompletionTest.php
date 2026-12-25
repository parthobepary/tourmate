<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\TripCompletion;
use App\Models\User;
use App\Support\TripRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TripCompletionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A trip that has already set off, so it can be closed off.
     */
    private function startedTour(User $owner): TourPlan
    {
        return TourPlan::factory()->create([
            'user_id' => $owner->id,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->subDays(3)->toDateString(),
        ]);
    }

    /**
     * Somebody who was accepted onto the trip.
     */
    private function traveller(TourPlan $tour): User
    {
        $user = User::factory()->create();

        $tour->interests()->create([
            'user_id' => $user->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        return $user;
    }

    // -----------------------------------------------------------------
    // Closing a trip off
    // -----------------------------------------------------------------

    public function test_a_planner_can_complete_a_trip_that_has_started(): void
    {
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);

        // Five on the trip, as a group would be.
        $members = collect(range(1, 4))->map(fn (): User => $this->traveller($tour));

        $everyone = $members->pluck('id')->push($owner->id);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", ['travellers' => $everyone->all()])
            ->assertRedirect();

        $tour->refresh();

        $this->assertSame(TourPlan::STATUS_DONE, $tour->status);
        $this->assertNotNull($tour->completed_at);
        $this->assertSame(5, $tour->completions()->count());
    }

    public function test_somebody_who_did_not_go_is_not_credited(): void
    {
        // This is the whole point of ticking rather than inferring from
        // the member list: being accepted is not the same as going.
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);
        $went = $this->traveller($tour);
        $stayedHome = $this->traveller($tour);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", [
                'travellers' => [$owner->id, $went->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('trip_completions', [
            'tour_plan_id' => $tour->id,
            'user_id' => $went->id,
            'confirmed_by_id' => $owner->id,
        ]);

        $this->assertDatabaseMissing('trip_completions', [
            'tour_plan_id' => $tour->id,
            'user_id' => $stayedHome->id,
        ]);
    }

    public function test_a_trip_cannot_be_completed_before_it_starts(): void
    {
        $owner = User::factory()->create();

        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'start_date' => now()->addDays(14)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
        ]);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", ['travellers' => [$owner->id]])
            ->assertRedirect();

        $this->assertNull($tour->fresh()->completed_at);
        $this->assertDatabaseCount('trip_completions', 0);
    }

    public function test_a_traveller_cannot_complete_somebody_elses_trip(): void
    {
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);
        $member = $this->traveller($tour);

        // A member is on the trip, but closing it off is the planner's
        // job — it decides what goes on everybody's record.
        $this->actingAs($member)
            ->post("/tours/{$tour->slug}/complete", ['travellers' => [$member->id]])
            ->assertForbidden();

        $this->assertNull($tour->fresh()->completed_at);
    }

    public function test_somebody_off_the_trip_cannot_be_credited(): void
    {
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);
        $outsider = User::factory()->create();

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", [
                'travellers' => [$owner->id, $outsider->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('trip_completions', ['user_id' => $outsider->id]);
        $this->assertSame(1, $tour->fresh()->completions()->count());
    }

    public function test_a_trip_cannot_be_completed_twice(): void
    {
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", ['travellers' => [$owner->id]])
            ->assertRedirect();

        // A second run would double every completion on it.
        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", ['travellers' => [$owner->id]])
            ->assertRedirect();

        $this->assertSame(1, $tour->fresh()->completions()->count());
    }

    public function test_reopening_a_trip_takes_the_confirmations_with_it(): void
    {
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);
        $member = $this->traveller($tour);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", [
                'travellers' => [$owner->id, $member->id],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/complete")
            ->assertRedirect();

        $tour->refresh();

        $this->assertNull($tour->completed_at);
        $this->assertSame(0, $tour->completions()->count());

        // And the trip can be closed off again afterwards, which the
        // unique key would refuse if the old rows had been left behind.
        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/complete", ['travellers' => [$owner->id]])
            ->assertRedirect();

        $this->assertSame(1, $tour->fresh()->completions()->count());
    }

    // -----------------------------------------------------------------
    // The record on a profile
    // -----------------------------------------------------------------

    public function test_the_record_counts_completed_out_of_finished(): void
    {
        $traveller = User::factory()->create();
        $planner = User::factory()->create();

        // Three trips closed off; they went on two of them.
        foreach ([true, true, false] as $went) {
            $tour = $this->startedTour($planner);

            $tour->interests()->create([
                'user_id' => $traveller->id,
                'status' => Interest::STATUS_ACCEPTED,
            ]);

            $this->actingAs($planner)->post("/tours/{$tour->slug}/complete", [
                'travellers' => $went ? [$planner->id, $traveller->id] : [$planner->id],
            ]);
        }

        $record = TripRecord::for($traveller);

        $this->assertSame(2, $record->completed());
        $this->assertSame(3, $record->finished());
        $this->assertSame(67, $record->rate());
    }

    public function test_a_trip_nobody_closed_off_counts_for_neither_side(): void
    {
        // Otherwise one planner forgetting the paperwork would quietly
        // lower the standing of everybody who travelled with them.
        $traveller = User::factory()->create();
        $planner = User::factory()->create();

        $done = $this->startedTour($planner);
        $done->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $this->actingAs($planner)->post("/tours/{$done->slug}/complete", [
            'travellers' => [$planner->id, $traveller->id],
        ]);

        // A second trip that happened but was never closed off.
        $forgotten = $this->startedTour($planner);
        $forgotten->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $record = TripRecord::for($traveller);

        $this->assertSame(1, $record->completed());
        $this->assertSame(1, $record->finished());
        $this->assertSame(100, $record->rate());
    }

    public function test_a_new_traveller_has_no_rate_rather_than_zero(): void
    {
        // A person who has not travelled yet has not failed at anything,
        // and "0%" would say that they had.
        $record = TripRecord::for(User::factory()->create());

        $this->assertNull($record->rate());
        $this->assertSame(0, $record->completed());
        $this->assertFalse($record->isTrusted());
    }

    public function test_an_upcoming_trip_is_not_counted_against_anybody(): void
    {
        $traveller = User::factory()->create();
        $planner = User::factory()->create();

        $upcoming = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'start_date' => now()->addDays(30)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
        ]);

        $upcoming->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $this->assertSame(0, TripRecord::for($traveller)->finished());
    }

    public function test_the_badge_needs_both_enough_trips_and_a_good_rate(): void
    {
        $planner = User::factory()->create();

        $steady = User::factory()->create();
        $newcomer = User::factory()->create();

        // Five trips, all seen through.
        foreach (range(1, 5) as $ignored) {
            $tour = $this->startedTour($planner);

            foreach ([$steady, $newcomer] as $person) {
                $tour->interests()->create([
                    'user_id' => $person->id,
                    'status' => Interest::STATUS_ACCEPTED,
                ]);
            }

            // The newcomer only went on the first one.
            $travellers = [$planner->id, $steady->id];

            if ($ignored === 1) {
                $travellers[] = $newcomer->id;
            }

            $this->actingAs($planner)->post("/tours/{$tour->slug}/complete", [
                'travellers' => $travellers,
            ]);
        }

        $this->assertTrue(TripRecord::for($steady)->isTrusted());

        // One out of five is 20%: plenty of finished trips, but not a
        // record anybody should be reassured by.
        $this->assertFalse(TripRecord::for($newcomer)->isTrusted());
    }

    public function test_a_perfect_record_over_too_few_trips_is_not_trusted_yet(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();

        foreach (range(1, 2) as $ignored) {
            $tour = $this->startedTour($planner);

            $tour->interests()->create([
                'user_id' => $traveller->id,
                'status' => Interest::STATUS_ACCEPTED,
            ]);

            $this->actingAs($planner)->post("/tours/{$tour->slug}/complete", [
                'travellers' => [$planner->id, $traveller->id],
            ]);
        }

        $record = TripRecord::for($traveller);

        $this->assertSame(100, $record->rate());
        $this->assertFalse($record->isTrusted());
    }

    public function test_the_profile_shows_the_trip_record(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();

        $tour = $this->startedTour($planner);
        $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $this->actingAs($planner)->post("/tours/{$tour->slug}/complete", [
            'travellers' => [$planner->id, $traveller->id],
        ]);

        $this->actingAs($traveller)
            ->get("/profile/{$traveller->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Profile/Show')
                ->where('profile.record.completed', 1)
                ->where('profile.record.finished', 1)
                ->where('profile.record.rate', 100)
                ->where('profile.record.is_trusted', false)
                ->has('completed_trips', 1)
            );
    }

    public function test_the_trip_page_offers_completion_only_to_its_planner(): void
    {
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);
        $member = $this->traveller($tour);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('completion.can_complete', true)
                ->where('completion.is_complete', false)
                // The owner and the one traveller.
                ->has('completion.travellers', 2)
            );

        $this->actingAs($member)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('completion.can_complete', false)
                ->has('completion.travellers', 0)
            );
    }

    public function test_a_completion_is_removed_with_its_trip(): void
    {
        $owner = User::factory()->create();
        $tour = $this->startedTour($owner);

        $this->actingAs($owner)->post("/tours/{$tour->slug}/complete", [
            'travellers' => [$owner->id],
        ]);

        $this->assertSame(1, TripCompletion::query()->count());

        $tour->forceDelete();

        $this->assertSame(0, TripCompletion::query()->count());
    }
}
