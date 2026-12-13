<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Walks the whole planner journey the way a person would: log in, post a
 * trip, open it, edit it, close it, delete it.
 */
class TourPlanFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_full_planner_journey(): void
    {
        $user = User::factory()->create([
            'email' => 'rafi@tourmate.test',
            'password' => 'password',
        ]);

        // Log in through the real form.
        $this->post('/login', [
            'email' => 'rafi@tourmate.test',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        // The dashboard is reachable and shows no trips yet.
        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('myTrips', 0));

        // Post a trip.
        $this->post('/tours', [
            'title' => 'Nilachal Trek',
            'destination' => 'Nilachal, Sylhet',
            'departure_from' => 'Dhaka',
            'description' => 'Tea gardens and a sunrise view from the top.',
            'start_date' => now()->addDays(20)->toDateString(),
            'end_date' => now()->addDays(23)->toDateString(),
            'budget_min' => 3500,
            'budget_max' => 5500,
            'max_members' => 7,
        ])->assertRedirect('/tours/nilachal-trek');

        $tour = TourPlan::first();

        $this->assertSame('Nilachal Trek', $tour->title);
        $this->assertSame($user->id, $tour->user_id);

        // The trip page shows the details and the edit controls.
        $this->get('/tours/nilachal-trek')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tour.title', 'Nilachal Trek')
                ->where('tour.destination', 'Nilachal, Sylhet')
                ->where('tour.budget_min', 3500)
                ->where('tour.budget_max', 5500)
                ->where('tour.max_members', 7)
                ->where('can_edit', true)
            );

        // It now shows up on the dashboard.
        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('myTrips', 1));

        // And on the public browse page.
        $this->get('/tours')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('trips.data', 1));

        // Edit it: change the title and close it to new applicants.
        $this->patch('/tours/nilachal-trek', [
            'title' => 'Nilachal Sunrise Trek',
            'destination' => 'Nilachal, Sylhet',
            'departure_from' => 'Dhaka',
            'description' => 'Tea gardens and a sunrise view from the top.',
            'start_date' => now()->addDays(20)->toDateString(),
            'end_date' => now()->addDays(23)->toDateString(),
            'budget_min' => 3500,
            'budget_max' => 5500,
            'max_members' => 7,
            'status' => 'closed',
        ])->assertRedirect('/tours/nilachal-sunrise-trek');

        $tour->refresh();

        $this->assertSame('Nilachal Sunrise Trek', $tour->title);
        $this->assertSame('nilachal-sunrise-trek', $tour->slug);
        $this->assertSame('closed', $tour->status);

        // A closed trip drops off the browse page.
        $this->get('/tours')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('trips.data', 0));

        // Delete it.
        $this->delete('/tours/nilachal-sunrise-trek')->assertRedirect('/dashboard');

        $this->assertSoftDeleted('tour_plans', ['id' => $tour->id]);
    }

    public function test_a_second_user_sees_the_trip_but_no_edit_controls(): void
    {
        $tour = TourPlan::factory()->create(['title' => 'Sajek Hill Trek']);

        $this->actingAs(User::factory()->create())
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tour.title', 'Sajek Hill Trek')
                ->where('can_edit', false)
            );
    }

    /**
     * The browser cannot send files over PATCH, so the edit form posts with a
     * spoofed method instead. The server has to honour that spoof, or the
     * edit form would silently do nothing.
     */
    public function test_an_edit_posted_with_a_spoofed_method_updates_the_trip(): void
    {
        $tour = TourPlan::factory()->create(['title' => 'Nilachal Trek']);

        $this->actingAs($tour->user)
            ->post("/tours/{$tour->slug}", [
                '_method' => 'PATCH',
                'title' => 'Nilachal Sunrise Trek',
                'destination' => 'Nilachal, Sylhet',
                'start_date' => now()->addDays(20)->toDateString(),
                'end_date' => now()->addDays(23)->toDateString(),
                'max_members' => 7,
                'status' => 'closed',
            ])
            ->assertRedirect('/tours/nilachal-sunrise-trek');

        $tour->refresh();

        $this->assertSame('Nilachal Sunrise Trek', $tour->title);
        $this->assertSame('closed', $tour->status);
    }

    /**
     * A create is a real POST, so it must not carry a spoofed method.
     */
    public function test_a_post_without_a_spoofed_method_creates_the_trip(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', [
                'title' => 'Tanjab Tilla Trek',
                'destination' => 'Tanjab Tilla, Moulvibazar',
                'start_date' => now()->addDays(20)->toDateString(),
                'end_date' => now()->addDays(22)->toDateString(),
                'max_members' => 6,
            ])
            ->assertRedirect('/tours/tanjab-tilla-trek');

        $this->assertSame('Tanjab Tilla Trek', TourPlan::first()->title);
    }

    /**
     * The spoofing field is plumbing, not trip data, so it must never reach
     * the database.
     */
    public function test_the_spoofed_method_field_is_not_stored_on_the_trip(): void
    {
        $tour = TourPlan::factory()->create();

        $this->actingAs($tour->user)
            ->post("/tours/{$tour->slug}", [
                '_method' => 'PATCH',
                'title' => 'Nilachal Sunrise Trek',
                'destination' => 'Nilachal, Sylhet',
                'start_date' => now()->addDays(20)->toDateString(),
                'end_date' => now()->addDays(23)->toDateString(),
                'max_members' => 7,
            ])
            ->assertRedirect();

        $this->assertArrayNotHasKey('_method', $tour->refresh()->getAttributes());
    }
}
