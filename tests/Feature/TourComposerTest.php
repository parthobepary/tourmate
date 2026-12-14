<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TourComposerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid trip form, plus whatever the test wants to change.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sajek Hill Trek',
            'destination' => 'Sajek, Bandarban',
            'departure_from' => 'Dhaka',
            'description' => 'Three days in the hills.',
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeek()->addDays(2)->toDateString(),
            'budget_min' => 4000,
            'budget_max' => 8000,
            'max_members' => 8,
        ], $overrides);
    }

    public function test_a_trip_can_be_posted_with_a_checklist(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'checklist' => [
                ['title' => 'Bring a tent', 'note' => 'Or rent one'],
                ['title' => 'Carry water', 'note' => null],
            ],
        ]))->assertRedirect();

        $tour = TourPlan::first();

        $this->assertDatabaseCount('tour_checklist_items', 2);
        $this->assertSame('Bring a tent', $tour->checklistItems()->first()->title);
        $this->assertSame(0, $tour->checklistItems()->first()->position);
        $this->assertSame(1, $tour->checklistItems()->get()->last()->position);
    }

    public function test_a_trip_is_posted_in_a_currency(): void
    {
        $user = User::factory()->create();

        // One trip has one currency. Every expense on it is in that
        // currency, so the balances add up without a rate.
        $this->actingAs($user)->post('/tours', $this->payload([
            'currency' => 'NPR',
        ]))->assertRedirect();

        $this->assertSame('NPR', TourPlan::first()->currency);
    }

    public function test_a_trip_falls_back_to_the_default_currency(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'currency' => null,
        ]))->assertRedirect();

        $this->assertSame('BDT', TourPlan::first()->currency);
    }

    public function test_an_unsupported_currency_is_refused(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'currency' => 'XYZ',
        ]))->assertSessionHasErrors('currency');

        $this->assertSame(0, TourPlan::count());
    }

    public function test_a_trip_can_be_posted_with_an_itinerary(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'itinerary' => [
                ['day_number' => 1, 'title' => 'Travel there', 'description' => 'Bus at 7am', 'place' => 'Dhaka'],
                ['day_number' => 2, 'title' => 'Climb the hill', 'description' => null, 'place' => 'Sajek'],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_itinerary_days', 2);
        $this->assertSame('Travel there', TourPlan::first()->itineraryDays()->first()->title);
    }

    public function test_a_trip_can_be_posted_with_places(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'places' => [
                ['name' => 'Machete point', 'note' => 'Best view'],
                ['name' => 'The waterfall', 'note' => null],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_places', 2);
    }

    public function test_a_trip_can_be_posted_with_tasks(): void
    {
        $user = User::factory()->create();
        $friend = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'tasks' => [
                [
                    'title' => 'Book the bus',
                    'note' => null,
                    'assigned_to' => $friend->id,
                    'due_date' => now()->addDays(3)->toDateString(),
                ],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_tasks', 1);

        $task = TourPlan::first()->tasks()->first();

        $this->assertSame($friend->id, $task->assigned_to);
        $this->assertSame(now()->addDays(3)->toDateString(), $task->due_date->toDateString());
    }

    public function test_a_blank_row_is_dropped(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'checklist' => [
                ['title' => 'Bring a tent', 'note' => null],
                ['title' => '   ', 'note' => 'nothing to say'],
                ['title' => 'Carry water', 'note' => null],
            ],
        ]))->assertRedirect();

        // The blank row is gone, and the two real rows keep their order.
        $this->assertDatabaseCount('tour_checklist_items', 2);
        $this->assertSame(
            ['Bring a tent', 'Carry water'],
            TourPlan::first()->checklistItems()->pluck('title')->all(),
        );
    }

    public function test_an_error_lands_on_the_right_row(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'places' => [
                ['name' => 'Machete point', 'note' => null],
                ['name' => str_repeat('a', 201), 'note' => null],
            ],
        ]))->assertSessionHasErrors('places.1.name');

        $this->assertDatabaseCount('tour_places', 0);
    }

    public function test_the_ui_key_never_reaches_the_database(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'checklist' => [
                ['title' => 'Bring a tent', 'note' => null, '_key' => 'new-0'],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseHas('tour_checklist_items', ['title' => 'Bring a tent']);
        $this->assertArrayNotHasKey('_key', TourPlan::first()->checklistItems()->first()->getAttributes());
    }

    public function test_an_unknown_assignee_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'tasks' => [
                ['title' => 'Book the bus', 'note' => null, 'assigned_to' => 999999, 'due_date' => null],
            ],
        ]))->assertSessionHasErrors('tasks.0.assigned_to');
    }

    public function test_the_sections_round_trip_through_an_edit(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $tour->checklistItems()->create(['title' => 'Bring a tent']);
        $tour->places()->create(['name' => 'Machete point']);

        $this->actingAs($user)->get("/tours/{$tour->slug}/edit")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Edit')
                ->has('content.checklist', 1)
                ->where('content.checklist.0.title', 'Bring a tent')
                ->has('content.places', 1)
                ->where('content.places.0.name', 'Machete point')
            );
    }

    public function test_editing_replaces_the_sections(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $tour->checklistItems()->create(['title' => 'Bring a tent']);
        $tour->checklistItems()->create(['title' => 'Carry water']);

        $this->actingAs($user)->patch("/tours/{$tour->slug}", $this->payload([
            'checklist' => [
                ['title' => 'Book the bus', 'note' => null],
            ],
        ]))->assertRedirect();

        // The dropped rows are removed.
        $this->assertDatabaseCount('tour_checklist_items', 1);
        $this->assertSame('Book the bus', $tour->fresh()->checklistItems()->first()->title);
    }

    public function test_a_row_that_is_sent_back_keeps_its_id(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $item = $tour->checklistItems()->create(['title' => 'Bring a tent']);

        $this->actingAs($user)->patch("/tours/{$tour->slug}", $this->payload([
            'checklist' => [
                ['id' => $item->id, 'title' => 'Bring a tent and a lamp', 'note' => null],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_checklist_items', 1);
        $this->assertSame('Bring a tent and a lamp', $tour->fresh()->checklistItems()->first()->title);
    }

    public function test_a_co_planner_can_save_the_sections(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($friend->id, ['role' => 'planner']);

        $this->actingAs($friend)->patch("/tours/{$tour->slug}", $this->payload([
            'places' => [
                ['name' => 'Machete point', 'note' => null],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_places', 1);
    }

    public function test_a_stranger_cannot_save_the_sections(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($stranger)->patch("/tours/{$tour->slug}", $this->payload([
            'places' => [
                ['name' => 'Machete point', 'note' => null],
            ],
        ]))->assertForbidden();

        $this->assertDatabaseCount('tour_places', 0);
    }
}
