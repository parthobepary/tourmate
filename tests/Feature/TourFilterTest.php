<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TourFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The trip slugs the browse page returned, in order.
     *
     * @return list<string>
     */
    protected function slugsOn(string $url): array
    {
        $response = $this->get($url)->assertOk();

        $slugs = $response->viewData('page')['props']['trips']['data']
            ?? $response->json('props.trips.data');

        return array_column($slugs ?? [], 'slug');
    }

    public function test_the_browse_page_lists_open_future_trips(): void
    {
        $user = User::factory()->create();

        $open = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'Open trip',
            'status' => TourPlan::STATUS_OPEN,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $closed = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'Closed trip',
            'status' => TourPlan::STATUS_CLOSED,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $past = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'Past trip',
            'status' => TourPlan::STATUS_OPEN,
            'start_date' => today()->subDays(5)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours');

        $this->assertContains($open->slug, $slugs);
        $this->assertNotContains($closed->slug, $slugs);
        $this->assertNotContains($past->slug, $slugs);
    }

    public function test_the_keyword_filter_searches_title_destination_and_description(): void
    {
        $user = User::factory()->create();

        $byTitle = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'Sajek Hill Trek',
            'destination' => 'Bandarban',
            'description' => 'Some hills.',
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $byDestination = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'A weekend away',
            'destination' => 'Sajek Valley',
            'description' => 'Nothing special.',
            'start_date' => today()->addDays(11)->toDateString(),
        ]);

        $byDescription = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'Another trip',
            'destination' => 'Khulna',
            'description' => 'We visit the sajek tea stalls on the way.',
            'start_date' => today()->addDays(12)->toDateString(),
        ]);

        $unrelated = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'City break',
            'destination' => 'Dhaka',
            'description' => 'Just the city.',
            'start_date' => today()->addDays(13)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours?q=sajek');

        $this->assertContains($byTitle->slug, $slugs);
        $this->assertContains($byDestination->slug, $slugs);
        $this->assertContains($byDescription->slug, $slugs);
        $this->assertNotContains($unrelated->slug, $slugs);
    }

    public function test_the_destination_filter_narrows_the_results(): void
    {
        $user = User::factory()->create();

        $sajek = TourPlan::factory()->create([
            'user_id' => $user->id,
            'destination' => 'Sajek, Bandarban',
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $other = TourPlan::factory()->create([
            'user_id' => $user->id,
            'destination' => 'Cox\'s Bazar',
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours?destination='.urlencode('Sajek, Bandarban'));

        $this->assertContains($sajek->slug, $slugs);
        $this->assertNotContains($other->slug, $slugs);
    }

    public function test_the_date_filters_bound_the_departure(): void
    {
        $user = User::factory()->create();

        $early = TourPlan::factory()->create([
            'user_id' => $user->id,
            'start_date' => today()->addDays(5)->toDateString(),
        ]);

        $middle = TourPlan::factory()->create([
            'user_id' => $user->id,
            'start_date' => today()->addDays(20)->toDateString(),
        ]);

        $late = TourPlan::factory()->create([
            'user_id' => $user->id,
            'start_date' => today()->addDays(60)->toDateString(),
        ]);

        $from = today()->addDays(10)->toDateString();
        $to = today()->addDays(30)->toDateString();

        $slugs = $this->slugsOn("/tours?from={$from}&to={$to}");

        $this->assertNotContains($early->slug, $slugs);
        $this->assertContains($middle->slug, $slugs);
        $this->assertNotContains($late->slug, $slugs);
    }

    public function test_the_budget_filter_excludes_trips_that_cost_too_much(): void
    {
        $user = User::factory()->create();

        $cheap = TourPlan::factory()->create([
            'user_id' => $user->id,
            'budget_max' => 3000,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $pricey = TourPlan::factory()->create([
            'user_id' => $user->id,
            'budget_max' => 9000,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $noLimit = TourPlan::factory()->create([
            'user_id' => $user->id,
            'budget_max' => null,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours?budget_max=5000');

        $this->assertContains($cheap->slug, $slugs);
        $this->assertNotContains($pricey->slug, $slugs);
        // A trip with no stated maximum is not excluded by a budget cap.
        $this->assertContains($noLimit->slug, $slugs);
    }

    public function test_the_status_filter_can_show_closed_trips_too(): void
    {
        $user = User::factory()->create();

        $open = TourPlan::factory()->create([
            'user_id' => $user->id,
            'status' => TourPlan::STATUS_OPEN,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $closed = TourPlan::factory()->create([
            'user_id' => $user->id,
            'status' => TourPlan::STATUS_CLOSED,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $this->assertContains($closed->slug, $this->slugsOn('/tours?status=all'));
        $this->assertNotContains($closed->slug, $this->slugsOn('/tours'));
        $this->assertContains($open->slug, $this->slugsOn('/tours?status=all'));
    }

    public function test_the_filters_are_echoed_back_to_the_page(): void
    {
        $this->get('/tours?q=sajek&destination=Sajek&budget_max=5000')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Index')
                ->where('filters.q', 'sajek')
                ->where('filters.destination', 'Sajek')
                ->where('filters.budget_max', 5000)
                ->where('filters.status', 'open'));
    }

    public function test_a_blank_filter_is_treated_as_no_filter(): void
    {
        $user = User::factory()->create();

        $trip = TourPlan::factory()->create([
            'user_id' => $user->id,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours?q=&destination=&budget_max=');

        $this->assertContains($trip->slug, $slugs);
    }

    public function test_a_nonsense_filter_is_ignored_rather_than_breaking_the_page(): void
    {
        $user = User::factory()->create();

        $trip = TourPlan::factory()->create([
            'user_id' => $user->id,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours?from=not-a-date&budget_max=abc');

        $this->assertContains($trip->slug, $slugs);
    }

    public function test_the_page_offers_the_destinations_that_have_trips(): void
    {
        $user = User::factory()->create();

        TourPlan::factory()->create([
            'user_id' => $user->id,
            'destination' => 'Sajek, Bandarban',
        ]);

        TourPlan::factory()->create([
            'user_id' => $user->id,
            'destination' => 'Cox\'s Bazar',
        ]);

        $this->get('/tours')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('TourPlans/Index')
                ->has('destinations', 2)
        );
    }

    public function test_the_pagination_keeps_the_filters(): void
    {
        $user = User::factory()->create();

        TourPlan::factory()->count(15)->create([
            'user_id' => $user->id,
            'destination' => 'Sajek, Bandarban',
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $this->get('/tours?destination=Sajek%2C+Bandarban&page=2')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Index')
                ->where('trips.current_page', 2)
                ->where('trips.total', 15)
            );
    }

    public function test_the_landing_page_shows_the_newest_open_trips(): void
    {
        $user = User::factory()->create();

        TourPlan::factory()->count(8)->create([
            'user_id' => $user->id,
            'status' => TourPlan::STATUS_OPEN,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $this->get('/')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->has('trips', 6)
        );
    }

    public function test_the_landing_page_hides_closed_trips(): void
    {
        $user = User::factory()->create();

        TourPlan::factory()->count(3)->create([
            'user_id' => $user->id,
            'status' => TourPlan::STATUS_CLOSED,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $this->get('/')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->has('trips', 0)
        );
    }
}
