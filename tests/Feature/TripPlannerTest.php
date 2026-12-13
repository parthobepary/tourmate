<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripPlannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_is_always_a_planner(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->assertTrue($tour->isPlannedBy($owner));
    }

    public function test_a_co_planner_can_edit_the_trip(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->assertTrue($tour->fresh()->isPlannedBy($friend));
        $this->assertTrue($friend->can('update', $tour));
    }

    public function test_a_stranger_cannot_edit_the_trip(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->assertFalse($tour->isPlannedBy($stranger));
        $this->assertFalse($stranger->can('update', $tour));
    }

    public function test_a_co_planner_cannot_delete_the_trip(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->assertFalse($friend->can('delete', $tour));
        $this->assertTrue($owner->can('delete', $tour));
    }

    public function test_a_co_planner_can_see_the_applicant_list(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->assertTrue($friend->can('manageApplicants', $tour));
    }

    public function test_a_co_planner_cannot_apply_to_the_trip(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->assertFalse($tour->fresh()->canBeAppliedToBy($friend));
    }

    public function test_a_co_planner_does_not_take_a_seat(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'max_members' => 4,
        ]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        // A co-planner has no interest row, so the seat count is untouched.
        $this->assertSame(4, $tour->fresh()->seatsRemaining());
    }

    public function test_the_planner_list_puts_the_owner_first(): void
    {
        $owner = User::factory()->create(['name' => 'Owner']);
        $friend = User::factory()->create(['name' => 'Friend']);
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $names = $tour->fresh()->plannerUsers()->pluck('name')->all();

        $this->assertSame(['Owner', 'Friend'], $names);
    }

    public function test_a_co_planner_joins_the_group_chat_as_an_owner(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $group = app(\App\Actions\StartConversation::class)->forTrip($tour->fresh());

        $this->assertTrue($group->members()->where('users.id', $friend->id)->exists());
        $this->assertSame(
            \App\Models\Conversation::ROLE_OWNER,
            $group->members()->where('users.id', $friend->id)->first()->pivot->role,
        );
    }

    public function test_an_accepted_traveller_may_take_part(): void
    {
        $owner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => \App\Models\Interest::STATUS_ACCEPTED,
        ]);

        $this->assertTrue($traveller->can('participate', $tour));
        $this->assertFalse(User::factory()->create()->can('participate', $tour));
    }
}
