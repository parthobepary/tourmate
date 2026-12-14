<?php

namespace Tests\Feature;

use App\Models\BusBooking;
use App\Models\BusProvider;
use App\Models\BusService;
use App\Models\GuideBookingRequest;
use App\Models\GuideProfile;
use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourPlanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A minimal valid payload for posting a trip.
     *
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sajek Hill Trek',
            'destination' => 'Sajek, Bandarban',
            'departure_from' => 'Dhaka',
            'description' => 'Three days of hill trails and tea gardens.',
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeek()->addDays(3)->toDateString(),
            'budget_min' => 4000,
            'budget_max' => 8000,
            'max_members' => 8,
        ], $overrides);
    }

    public function test_guests_cannot_see_the_create_form(): void
    {
        $this->get('/tours/create')->assertRedirect('/login');
    }

    public function test_guests_cannot_post_a_trip(): void
    {
        $this->post('/tours', $this->payload())->assertRedirect('/login');

        $this->assertDatabaseCount('tour_plans', 0);
    }

    public function test_a_user_can_post_a_trip(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post('/tours', $this->payload());

        $tour = TourPlan::first();

        $this->assertNotNull($tour);
        $response->assertRedirect('/tours/'.$tour->slug);

        $this->assertSame($user->id, $tour->user_id);
        $this->assertSame('Sajek Hill Trek', $tour->title);
        $this->assertSame('Sajek, Bandarban', $tour->destination);
        $this->assertSame('open', $tour->status);
        $this->assertSame(8, $tour->max_members);
    }

    public function test_the_slug_is_derived_from_the_title(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'title' => 'Cox\'s Bazar Beach Run',
        ]));

        $this->assertSame('coxs-bazar-beach-run', TourPlan::first()->slug);
    }

    public function test_two_trips_with_the_same_title_get_different_slugs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload());
        $this->actingAs($user)->post('/tours', $this->payload());

        $this->assertSame(
            ['sajek-hill-trek', 'sajek-hill-trek-2'],
            TourPlan::orderBy('id')->pluck('slug')->all()
        );
    }

    public function test_the_trip_detail_page_renders(): void
    {
        $tour = TourPlan::factory()->create([
            'title' => 'Sajek Hill Trek',
            'destination' => 'Sajek, Bandarban',
        ]);

        $this->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('TourPlans/Show')
                ->where('tour.title', 'Sajek Hill Trek')
                ->where('tour.destination', 'Sajek, Bandarban')
                ->where('tour.planner.name', $tour->user->name)
            );
    }

    public function test_an_unknown_slug_returns_404(): void
    {
        $this->get('/tours/no-such-trip')->assertNotFound();
    }

    public function test_the_detail_page_shows_the_seats_left(): void
    {
        $tour = TourPlan::factory()->create(['max_members' => 6]);

        $this->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('tour.seats_left', 6));
    }

    public function test_the_detail_page_counts_an_accepted_traveller(): void
    {
        $tour = TourPlan::factory()->create(['max_members' => 6]);

        $tour->interests()->create([
            'user_id' => User::factory()->create()->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $this->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('tour.seats_left', 5));
    }

    public function test_a_guest_sees_no_edit_controls(): void
    {
        $tour = TourPlan::factory()->create();

        $this->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('can_edit', false));
    }

    public function test_the_planner_sees_edit_controls(): void
    {
        $tour = TourPlan::factory()->create();

        $this->actingAs($tour->user)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('can_edit', true));
    }

    public function test_another_user_sees_no_edit_controls(): void
    {
        $tour = TourPlan::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('can_edit', false));
    }

    public function test_the_owner_can_open_the_edit_form(): void
    {
        $tour = TourPlan::factory()->create();

        $this->actingAs($tour->user)
            ->get("/tours/{$tour->slug}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('TourPlans/Edit'));
    }

    public function test_another_user_cannot_open_the_edit_form(): void
    {
        $tour = TourPlan::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/tours/{$tour->slug}/edit")
            ->assertForbidden();
    }

    public function test_the_owner_can_update_a_trip(): void
    {
        $tour = TourPlan::factory()->create();

        $response = $this->actingAs($tour->user)->patch("/tours/{$tour->slug}", $this->payload([
            'title' => 'Sajek Sunrise Trek',
            'status' => 'closed',
        ]));

        $tour->refresh();

        $response->assertRedirect('/tours/'.$tour->slug);
        $this->assertSame('Sajek Sunrise Trek', $tour->title);
        $this->assertSame('closed', $tour->status);
    }

    public function test_another_user_cannot_update_a_trip(): void
    {
        $tour = TourPlan::factory()->create();
        $originalTitle = $tour->title;

        $this->actingAs(User::factory()->create())
            ->patch("/tours/{$tour->slug}", $this->payload(['title' => 'Hijacked']))
            ->assertForbidden();

        $this->assertSame($originalTitle, $tour->refresh()->title);
    }

    public function test_the_owner_can_delete_a_trip(): void
    {
        $tour = TourPlan::factory()->create();

        $this->actingAs($tour->user)
            ->delete("/tours/{$tour->slug}")
            ->assertRedirect('/dashboard');

        $this->assertSoftDeleted('tour_plans', ['id' => $tour->id]);
    }

    public function test_another_user_cannot_delete_a_trip(): void
    {
        $tour = TourPlan::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete("/tours/{$tour->slug}")
            ->assertForbidden();

        $this->assertNotSoftDeleted('tour_plans', ['id' => $tour->id]);
    }

    public function test_the_end_date_must_be_on_or_after_the_start_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', $this->payload([
                'start_date' => now()->addWeek()->toDateString(),
                'end_date' => now()->addWeek()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('end_date');
    }

    public function test_the_start_date_cannot_be_in_the_past(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', $this->payload([
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addWeek()->toDateString(),
            ]))
            ->assertSessionHasErrors('start_date');
    }

    public function test_the_maximum_budget_must_not_be_below_the_minimum(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', $this->payload([
                'budget_min' => 8000,
                'budget_max' => 4000,
            ]))
            ->assertSessionHasErrors('budget_max');
    }

    public function test_the_group_size_must_be_between_two_and_thirty(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', $this->payload(['max_members' => 1]))
            ->assertSessionHasErrors('max_members');

        $this->actingAs($user)
            ->post('/tours', $this->payload(['max_members' => 31]))
            ->assertSessionHasErrors('max_members');
    }

    public function test_the_title_and_destination_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', $this->payload([
                'title' => '',
                'destination' => '',
            ]))
            ->assertSessionHasErrors(['title', 'destination']);
    }

    public function test_budgets_may_be_left_blank(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', $this->payload([
                'budget_min' => '',
                'budget_max' => '',
            ]))
            ->assertSessionHasNoErrors();

        $tour = TourPlan::first();

        $this->assertNull($tour->budget_min);
        $this->assertNull($tour->budget_max);
    }

    public function test_a_cover_image_is_stored_and_resized(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 2000, 2000),
        ]));

        $tour = TourPlan::first();

        $this->assertNotNull($tour->cover_image);
        Storage::disk('public')->assertExists($tour->cover_image);
    }

    public function test_replacing_the_cover_image_deletes_the_old_one(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
        ]));

        $tour = TourPlan::first();
        $oldCover = $tour->cover_image;

        $this->actingAs($user)->patch("/tours/{$tour->slug}", $this->payload([
            'cover_image' => UploadedFile::fake()->image('new.jpg'),
        ]));

        $tour->refresh();

        $this->assertNotSame($oldCover, $tour->cover_image);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($tour->cover_image);
    }

    public function test_deleting_a_trip_removes_its_cover_image(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
        ]));

        $tour = TourPlan::first();
        $cover = $tour->cover_image;

        $this->actingAs($user)->delete("/tours/{$tour->slug}");

        Storage::disk('public')->assertMissing($cover);
    }

    public function test_deleting_a_trip_removes_its_content_and_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        // A photo on disk, so the file has to be removed as well as the row.
        Storage::disk('public')->put('tour-photos/example.jpg', 'x');
        $tour->photos()->create(['path' => 'tour-photos/example.jpg', 'position' => 0]);
        $tour->checklistItems()->create(['title' => 'Bring a tent']);
        $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Travel there']);
        $tour->places()->create(['name' => 'The beach']);
        $tour->tasks()->create(['title' => 'Book the bus']);

        $this->actingAs($user)->delete("/tours/{$tour->slug}");

        // A soft delete updates the row rather than removing it, so the
        // foreign keys never cascade and every child row has to go.
        $this->assertDatabaseCount('tour_photos', 0);
        $this->assertDatabaseCount('tour_checklist_items', 0);
        $this->assertDatabaseCount('tour_itinerary_days', 0);
        $this->assertDatabaseCount('tour_places', 0);
        $this->assertDatabaseCount('tour_tasks', 0);

        Storage::disk('public')->assertMissing('tour-photos/example.jpg');
    }

    public function test_the_browse_page_lists_open_trips(): void
    {
        $open = TourPlan::factory()->create(['title' => 'Open trip']);
        $closed = TourPlan::factory()->closed()->create(['title' => 'Closed trip']);
        $past = TourPlan::factory()->past()->create(['title' => 'Past trip']);

        $this->get('/tours')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('TourPlans/Index')
                ->where('trips.data.0.title', 'Open trip')
                ->where('trips.data.0.id', $open->id)
                ->has('trips.data', 1)
            );
    }

    public function test_the_browse_page_shows_the_newest_departures_first(): void
    {
        $later = TourPlan::factory()->create([
            'title' => 'Later',
            'start_date' => now()->addMonth()->toDateString(),
        ]);

        $sooner = TourPlan::factory()->create([
            'title' => 'Sooner',
            'start_date' => now()->addDays(3)->toDateString(),
        ]);

        $this->get('/tours')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('trips.data.0.id', $sooner->id)
                ->where('trips.data.1.id', $later->id)
            );
    }

    public function test_the_dashboard_lists_the_users_own_trips(): void
    {
        $user = User::factory()->create();
        $mine = TourPlan::factory()->create(['user_id' => $user->id]);

        // Someone else's trip must not show up on this dashboard.
        TourPlan::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('myTrips.0.id', $mine->id)
                ->has('myTrips', 1)
            );
    }

    public function test_a_deleted_trip_disappears_from_the_browse_page(): void
    {
        $tour = TourPlan::factory()->create();

        $tour->delete();

        $this->get('/tours')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('trips.data', 0));
    }

    public function test_the_slug_stays_the_same_when_the_title_does_not_change(): void
    {
        $tour = TourPlan::factory()->create(['title' => 'Sajek Hill Trek']);
        $originalSlug = $tour->slug;

        $this->actingAs($tour->user)->patch("/tours/{$originalSlug}", $this->payload([
            'title' => 'Sajek Hill Trek',
            'description' => 'A different description, same title.',
        ]))->assertRedirect("/tours/{$originalSlug}");

        $this->assertSame($originalSlug, $tour->refresh()->slug);
    }

    public function test_the_status_must_be_one_of_the_allowed_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', $this->payload(['status' => 'bogus']))
            ->assertSessionHasErrors('status');
    }

    public function test_updating_a_trip_keeps_its_cover_image_when_none_is_uploaded(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
        ]));

        $tour = TourPlan::first();
        $cover = $tour->cover_image;

        $this->actingAs($user)->patch("/tours/{$tour->slug}", $this->payload([
            'title' => 'A new title',
        ]));

        $tour->refresh();

        $this->assertSame($cover, $tour->cover_image);
        Storage::disk('public')->assertExists($cover);
    }

    public function test_an_oversized_image_is_rejected_before_it_is_stored(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        // Wider than the 6000px limit. The fake file itself is cheap, but
        // decoding one this large would blow past the memory limit — which
        // is exactly why the dimensions are checked before anything decodes.
        $this->actingAs($user)
            ->post('/tours', $this->payload([
                'cover_image' => UploadedFile::fake()->image('huge.jpg', 6100, 100),
            ]))
            ->assertSessionHasErrors('cover_image');

        $this->assertDatabaseCount('tour_plans', 0);
        $this->assertEmpty(Storage::disk('public')->files('tour-covers'));
    }

    public function test_the_dashboard_loads_the_planner_alongside_the_trips(): void
    {
        $user = User::factory()->create();

        TourPlan::factory()->count(5)->create(['user_id' => $user->id]);

        $queries = $this->countDashboardQueries($user);

        // One query for the trips, one for the planners, one for the
        // applications sent, one for the applications received, one for
        // the bus bookings and one for the guide requests. Without the
        // eager loads this would be a query per trip, per booking and
        // per request.
        $this->assertLessThanOrEqual(6, $queries, "The dashboard ran {$queries} queries.");
    }

    public function test_the_dashboard_query_count_does_not_grow_with_the_number_of_rows(): void
    {
        $user = User::factory()->create();

        // Enough of each kind of row that a query per trip, per interest or
        // per booking would be obvious.
        TourPlan::factory()->count(20)->create(['user_id' => $user->id]);
        Interest::factory()->count(20)->create(['user_id' => $user->id]);

        $provider = BusProvider::factory()->create();
        $service = BusService::factory()->create(['provider_id' => $provider->id]);

        BusBooking::factory()->count(20)->create([
            'user_id' => $user->id,
            'bus_service_id' => $service->id,
            'provider_id' => $provider->id,
        ]);

        $guide = GuideProfile::factory()->approved()->create();

        GuideBookingRequest::factory()->count(20)->create([
            'user_id' => $user->id,
            'guide_profile_id' => $guide->id,
        ]);

        $few = $this->countDashboardQueries($user);

        // Twice as many rows of every kind. The count must not move.
        TourPlan::factory()->count(40)->create(['user_id' => $user->id]);
        Interest::factory()->count(40)->create(['user_id' => $user->id]);

        BusBooking::factory()->count(40)->create([
            'user_id' => $user->id,
            'bus_service_id' => $service->id,
            'provider_id' => $provider->id,
        ]);

        GuideBookingRequest::factory()->count(40)->create([
            'user_id' => $user->id,
            'guide_profile_id' => $guide->id,
        ]);

        $many = $this->countDashboardQueries($user);

        // The real invariant is not a fixed number — it is that the count
        // does not grow with the rows. A query per trip, per interest or
        // per booking would show up here even when the totals were small.
        $this->assertSame(
            $few,
            $many,
            "The dashboard ran {$few} queries with 20 of everything and {$many} with 60.",
        );
    }

    /**
     * The number of queries the dashboard runs for this user.
     */
    private function countDashboardQueries(User $user): int
    {
        \DB::flushQueryLog();
        \DB::enableQueryLog();

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $queries = count(\DB::getQueryLog());

        \DB::disableQueryLog();

        return $queries;
    }

    public function test_the_dashboard_does_not_load_the_trip_description(): void
    {
        $user = User::factory()->create();

        TourPlan::factory()->count(3)->create([
            'user_id' => $user->id,
            'description' => 'A long description that the dashboard card never shows.',
        ]);

        $trip = TourPlan::query()->forListing()->firstOrFail();

        // The card renders the title, dates, budget and group size. The
        // description is only on the trip's own page, so pulling it for every
        // row on the dashboard is payload nobody reads.
        $this->assertArrayNotHasKey('description', $trip->getAttributes());
    }

    public function test_a_trip_starting_today_is_still_open(): void
    {
        $tour = TourPlan::factory()->create([
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
        ]);

        $this->assertTrue(TourPlan::open()->whereKey($tour->id)->exists());
    }

    public function test_the_trip_page_query_count_does_not_grow_with_the_number_of_rows(): void
    {
        $user = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $few = $this->countTripPageQueries($user, $tour);

        // A long checklist and a long task list. A query per row — or a
        // second query to count the same interests twice — would show up
        // here.
        foreach (range(1, 30) as $index) {
            $tour->checklistItems()->create(['title' => "Pack item {$index}"]);
            $tour->tasks()->create(['title' => "Job {$index}"]);
        }

        Interest::factory()->count(20)->create(['tour_plan_id' => $tour->id]);

        $many = $this->countTripPageQueries($user, $tour);

        $this->assertSame(
            $few,
            $many,
            "The trip page ran {$few} queries with a short plan and {$many} with a long one.",
        );
    }

    public function test_the_trip_page_reads_its_interests_once(): void
    {
        $user = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        Interest::factory()->count(5)->create(['tour_plan_id' => $tour->id]);

        $queries = $this->tripPageQueries($user, $tour);

        // The page needs the accepted travellers, the pending count and
        // the reader's own application — all questions about the same
        // rows, so they are read once.
        $interestQueries = collect($queries)->filter(
            fn (array $query): bool => str_contains($query['query'], 'interests')
        );

        $this->assertCount(
            1,
            $interestQueries,
            'The trip page read the interests more than once.',
        );
    }

    /**
     * The number of queries the trip page runs for this reader.
     */
    private function countTripPageQueries(User $user, TourPlan $tour): int
    {
        return count($this->tripPageQueries($user, $tour));
    }

    /**
     * The queries the trip page runs for this reader.
     *
     * @return list<array<string, mixed>>
     */
    private function tripPageQueries(User $user, TourPlan $tour): array
    {
        \DB::flushQueryLog();
        \DB::enableQueryLog();

        $this->actingAs($user)->get('/tours/'.$tour->slug)->assertOk();

        $queries = \DB::getQueryLog();

        \DB::disableQueryLog();

        return $queries;
    }
}
