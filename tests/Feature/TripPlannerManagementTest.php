<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TripPlannerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_planner_sees_the_planning_card(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->has('planners', 1)
                ->where('planners.0.name', $owner->name)
            );
    }

    public function test_the_owner_is_first_in_the_planner_list(): void
    {
        $owner = User::factory()->create(['name' => 'Owner']);
        $friend = User::factory()->create(['name' => 'Friend']);
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('planners.0.name', 'Owner')
                ->where('planners.1.name', 'Friend')
            );
    }

    public function test_a_co_planner_can_be_added_by_email(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/planners", ['email' => $friend->email])
            ->assertRedirect();

        $this->assertDatabaseHas('trip_planners', [
            'tour_plan_id' => $tour->id,
            'user_id' => $friend->id,
            'role' => 'planner',
        ]);
    }

    public function test_the_owner_cannot_be_added_again(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/planners", ['email' => $owner->email])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('trip_planners', 0);
    }

    public function test_the_same_person_cannot_be_added_twice(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->post("/tours/{$tour->slug}/planners", ['email' => $friend->email]);
        $this->actingAs($owner)->post("/tours/{$tour->slug}/planners", ['email' => $friend->email])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('trip_planners', 1);
    }

    public function test_an_unknown_email_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/planners", ['email' => 'nobody@example.com'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('trip_planners', 0);
    }

    public function test_a_co_planner_joins_the_group_chat(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->post("/tours/{$tour->slug}/planners", ['email' => $friend->email]);

        $group = app(\App\Actions\StartConversation::class)->forTrip($tour->fresh());

        $this->assertTrue($group->members()->where('users.id', $friend->id)->exists());
    }

    public function test_a_co_planner_can_be_removed(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/planners/{$friend->id}")
            ->assertRedirect();

        $this->assertDatabaseCount('trip_planners', 0);
    }

    public function test_a_stranger_cannot_remove_a_planner(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->actingAs($stranger)
            ->delete("/tours/{$tour->slug}/planners/{$friend->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('trip_planners', 1);
    }

    public function test_the_search_only_returns_people_who_could_be_invited(): void
    {
        $owner = User::factory()->create(['name' => 'Rafi']);
        $friend = User::factory()->create(['name' => 'Rafi Ahmed']);
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/planners/search?q=Rafi")
            ->assertOk()
            ->assertJsonFragment(['id' => $friend->id])
            // The owner is not offered — they already plan the trip.
            ->assertJsonMissing(['id' => $owner->id]);
    }

    public function test_a_stranger_cannot_search_for_people(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/planners/search?q=Rafi")
            ->assertForbidden();
    }

    public function test_an_empty_search_returns_nothing(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/planners/search?q=")
            ->assertOk()
            ->assertJson([]);
    }
}
