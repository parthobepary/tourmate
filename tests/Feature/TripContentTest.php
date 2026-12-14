<?php

namespace Tests\Feature;

use App\Events\TripContentUpdated;
use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\TourTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TripContentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A trip with the owner as its planner.
     */
    private function tour(User $owner): TourPlan
    {
        return TourPlan::factory()->create(['user_id' => $owner->id]);
    }

    /**
     * Somebody who has been accepted onto the trip.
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

    public function test_a_member_can_tick_a_checklist_item(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $item = $tour->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/checklist/{$item->id}")
            ->assertRedirect();

        $item->refresh();

        $this->assertTrue($item->is_done);
        $this->assertSame($member->id, $item->done_by);
    }

    public function test_ticking_an_item_again_puts_it_back(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $item = $tour->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);

        $this->actingAs($member)->patch("/tours/{$tour->slug}/checklist/{$item->id}");
        $this->actingAs($member)->patch("/tours/{$tour->slug}/checklist/{$item->id}");

        $item->refresh();

        $this->assertFalse($item->is_done);
        $this->assertNull($item->done_by);
    }

    public function test_the_trip_page_says_which_items_are_ticked(): void
    {
        // The person who taps the tick is not sent the broadcast — it
        // goes to the others in the room — so their own board has to
        // follow the response to their own tap. The page therefore has
        // to carry the ticked state in its props, and it has to carry
        // it again once the item is ticked.
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $item = $tour->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);

        $this->actingAs($member)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->where('checklist.0.is_done', false)
            );

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/checklist/{$item->id}")
            ->assertRedirect();

        $this->actingAs($member)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->where('checklist.0.is_done', true)
            );
    }

    public function test_a_stranger_cannot_tick_a_checklist_item(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $item = $tour->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);

        $this->actingAs($stranger)
            ->patch("/tours/{$tour->slug}/checklist/{$item->id}")
            ->assertForbidden();

        $this->assertFalse($item->refresh()->is_done);
    }

    public function test_an_item_from_another_trip_cannot_be_ticked(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $other = $this->tour(User::factory()->create());
        $member = $this->traveller($tour);

        $item = $other->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/checklist/{$item->id}")
            ->assertNotFound();
    }

    public function test_a_member_can_claim_a_task(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $task = $tour->tasks()->create(['title' => 'Book the bus', 'position' => 0]);

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/tasks/{$task->id}", ['assigned_to' => $member->id])
            ->assertRedirect();

        $this->assertSame($member->id, $task->refresh()->assigned_to);
    }

    public function test_a_task_can_be_released(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $task = $tour->tasks()->create([
            'title' => 'Book the bus',
            'assigned_to' => $member->id,
            'position' => 0,
        ]);

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/tasks/{$task->id}", ['assigned_to' => null])
            ->assertRedirect();

        $this->assertNull($task->refresh()->assigned_to);
    }

    public function test_the_first_claim_of_a_task_wins(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $first = $this->traveller($tour);
        $second = $this->traveller($tour);

        $task = $tour->tasks()->create(['title' => 'Book the bus', 'position' => 0]);

        $this->actingAs($first)
            ->patch("/tours/{$tour->slug}/tasks/{$task->id}", ['assigned_to' => $first->id])
            ->assertRedirect();

        // The second person is refused rather than overwriting the first.
        $this->actingAs($second)
            ->patch("/tours/{$tour->slug}/tasks/{$task->id}", ['assigned_to' => $second->id])
            ->assertForbidden();

        $this->assertSame($first->id, $task->refresh()->assigned_to);
    }

    public function test_a_task_cannot_be_assigned_to_a_stranger(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $stranger = User::factory()->create();

        $task = $tour->tasks()->create(['title' => 'Book the bus', 'position' => 0]);

        // A browser can send any user id, so the server checks it.
        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/tasks/{$task->id}", ['assigned_to' => $stranger->id])
            ->assertRedirect();

        $this->assertNull($task->refresh()->assigned_to);
    }

    public function test_a_stranger_cannot_claim_a_task(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $task = $tour->tasks()->create(['title' => 'Book the bus', 'position' => 0]);

        $this->actingAs($stranger)
            ->patch("/tours/{$tour->slug}/tasks/{$task->id}", ['assigned_to' => $stranger->id])
            ->assertForbidden();

        $this->assertNull($task->refresh()->assigned_to);
    }

    public function test_a_task_can_be_ticked_off(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $task = $tour->tasks()->create(['title' => 'Book the bus', 'position' => 0]);

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/tasks/{$task->id}", ['is_done' => true])
            ->assertRedirect();

        $this->assertTrue($task->refresh()->is_done);
    }

    public function test_the_trip_page_shows_the_plan(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);
        $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Dhaka to Sajek', 'position' => 0]);
        $tour->places()->create(['name' => 'Sajek Hill', 'position' => 0]);
        $tour->tasks()->create(['title' => 'Book the bus', 'position' => 0]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->has('checklist', 1)
                ->has('itinerary', 1)
                ->has('places', 1)
                ->has('tasks', 1)
                ->has('planners', 1)
            );
    }

    public function test_a_member_may_take_part_but_a_stranger_may_not(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $stranger = User::factory()->create();

        $this->actingAs($member)
            ->get("/tours/{$tour->slug}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('can_participate', true)
            );

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('can_participate', false)
            );
    }

    public function test_ticking_an_item_broadcasts_the_change(): void
    {
        Event::fake([TripContentUpdated::class]);

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $item = $tour->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);

        $this->actingAs($member)->patch("/tours/{$tour->slug}/checklist/{$item->id}");

        Event::assertDispatched(TripContentUpdated::class, function (TripContentUpdated $event) {
            return $event->section === 'checklist'
                && count($event->payload) === 1
                && $event->payload[0]['is_done'] === true;
        });
    }

    public function test_the_trip_event_uses_the_name_the_browser_listens_for(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $item = $tour->checklistItems()->create(['title' => 'Bring a tent', 'position' => 0]);

        $event = new TripContentUpdated($tour, 'checklist', []);

        $this->assertSame('private-tour.'.$tour->id, $event->broadcastOn()[0]->name);
        $this->assertSame('trip.updated', $event->broadcastAs());
    }

    public function test_the_trip_channel_is_only_open_to_the_trip(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $stranger = User::factory()->create();

        $channels = app(\Illuminate\Contracts\Broadcasting\Factory::class)->getChannels();

        $callback = $channels['tour.{tourId}'];

        $this->assertTrue($callback($member, $tour->id));
        $this->assertTrue($callback($owner, $tour->id));
        $this->assertFalse($callback($stranger, $tour->id));
    }

    public function test_a_planner_can_be_added_and_removed(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/planners", ['email' => $friend->email])
            ->assertRedirect();

        $this->assertTrue($tour->fresh()->isPlannedBy($friend));

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/planners/{$friend->id}")
            ->assertRedirect();

        $this->assertFalse($tour->fresh()->isPlannedBy($friend));
    }

    public function test_a_stranger_cannot_add_a_planner(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/planners", ['email' => $friend->email])
            ->assertForbidden();

        $this->assertFalse($tour->fresh()->isPlannedBy($friend));
    }

    public function test_the_owner_cannot_be_removed_as_a_planner(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/planners/{$owner->id}")
            ->assertRedirect();

        $this->assertTrue($tour->fresh()->isPlannedBy($owner));
    }

    public function test_people_can_be_searched_for(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create(['name' => 'Rafi Ahmed']);
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/planners/search?q=Rafi")
            ->assertOk()
            ->assertJsonFragment(['id' => $friend->id, 'name' => 'Rafi Ahmed']);
    }
}
