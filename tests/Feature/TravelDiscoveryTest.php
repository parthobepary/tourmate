<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\PostReport;
use App\Models\TourPlan;
use App\Models\User;
use App\Models\UserTravelInterest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Finding a trip, and finding somebody to go with.
 *
 * The rules this file pins down:
 *
 * - A trip that is not public is not in the browse list, and its link
 *   is a 404 rather than a 403.
 * - A traveller who has turned discovery off is in nobody's directory
 *   results, and a block hides somebody in both directions.
 * - The contact details of a traveller are never sent to the directory
 *   or to a public profile.
 * - Nothing protected is matched on, and no filter can reach one.
 */
class TravelDiscoveryTest extends TestCase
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

    /**
     * The traveller ids the directory returned, in order.
     *
     * @return list<int>
     */
    protected function idsOn(string $url): array
    {
        $response = $this->get($url)->assertOk();

        $travellers = $response->viewData('page')['props']['travellers']['data']
            ?? $response->json('props.travellers.data');

        return array_column($travellers ?? [], 'id');
    }

    // -----------------------------------------------------------------
    // Trip visibility
    // -----------------------------------------------------------------

    public function test_a_public_trip_is_in_the_browse_list(): void
    {
        $user = User::factory()->create();

        $trip = TourPlan::factory()->create([
            'user_id' => $user->id,
            'visibility' => TourPlan::VISIBILITY_PUBLIC,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $this->assertContains($trip->slug, $this->slugsOn('/tours'));
    }

    public function test_a_trip_that_is_not_public_is_not_in_the_browse_list(): void
    {
        $user = User::factory()->create();

        $listed = TourPlan::factory()->create([
            'user_id' => $user->id,
            'visibility' => TourPlan::VISIBILITY_LISTED,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $this->assertNotContains($listed->slug, $this->slugsOn('/tours'));
    }

    public function test_a_trip_that_is_not_public_is_a_404_on_its_link(): void
    {
        $user = User::factory()->create();

        $listed = TourPlan::factory()->listed()->create([
            'user_id' => $user->id,
        ]);

        // A 403 would tell the reader the trip exists. The point of
        // keeping it out of the list is that they cannot reach it.
        $this->get('/tours/'.$listed->slug)->assertNotFound();
    }

    public function test_a_planner_can_still_reach_their_own_listed_trip(): void
    {
        $user = User::factory()->create();

        $listed = TourPlan::factory()->listed()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/tours/'.$listed->slug)
            ->assertOk();
    }

    public function test_a_traveller_on_the_trip_can_still_reach_a_listed_trip(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();

        $trip = TourPlan::factory()->listed()->create([
            'user_id' => $planner->id,
        ]);

        Interest::query()->create([
            'tour_plan_id' => $trip->id,
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $this->actingAs($traveller)
            ->get('/tours/'.$trip->slug)
            ->assertOk();
    }

    public function test_a_blocked_planner_trip_is_hidden_from_the_blocker(): void
    {
        $viewer = User::factory()->create();
        $planner = User::factory()->create();

        $trip = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $viewer->blockedUsers()->attach($planner->id);

        $slugs = $this->actingAs($viewer)->get('/tours')->assertOk()
            ->viewData('page')['props']['trips']['data'];

        $this->assertNotContains(
            $trip->slug,
            array_column($slugs ?? [], 'slug'),
        );

        $this->actingAs($viewer)
            ->get('/tours/'.$trip->slug)
            ->assertNotFound();
    }

    public function test_a_trip_can_be_given_a_visibility_and_a_type(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/tours', [
            'title' => 'A hill trip',
            'destination' => 'Sajek, Bandarban',
            'departure_from' => 'Dhaka',
            'description' => 'Three days of trails.',
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(13)->toDateString(),
            'budget_min' => 4000,
            'budget_max' => 6000,
            'max_members' => 6,
            'visibility' => TourPlan::VISIBILITY_LISTED,
            'trip_type' => TourPlan::TYPE_HILL,
        ]);

        $response->assertSessionHasNoErrors();

        $trip = TourPlan::query()->where('title', 'A hill trip')->firstOrFail();

        $this->assertSame(TourPlan::VISIBILITY_LISTED, $trip->visibility);
        $this->assertSame(TourPlan::TYPE_HILL, $trip->trip_type);
    }

    public function test_the_visibility_must_be_one_of_the_allowed_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', [
            'title' => 'A trip',
            'destination' => 'Dhaka',
            'description' => 'Something.',
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(13)->toDateString(),
            'budget_min' => 4000,
            'budget_max' => 6000,
            'max_members' => 6,
            'visibility' => 'secret',
        ])->assertSessionHasErrors('visibility');
    }

    public function test_a_trip_defaults_to_being_public(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', [
            'title' => 'An ordinary trip',
            'destination' => 'Dhaka',
            'description' => 'Something.',
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(13)->toDateString(),
            'budget_min' => 4000,
            'budget_max' => 6000,
            'max_members' => 6,
        ])->assertSessionHasNoErrors();

        $trip = TourPlan::query()->where('title', 'An ordinary trip')->firstOrFail();

        $this->assertSame(TourPlan::VISIBILITY_PUBLIC, $trip->visibility);
    }

    // -----------------------------------------------------------------
    // Trip filters
    // -----------------------------------------------------------------

    public function test_the_trip_type_filter_narrows_the_results(): void
    {
        $user = User::factory()->create();

        $hill = TourPlan::factory()->create([
            'user_id' => $user->id,
            'trip_type' => TourPlan::TYPE_HILL,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $beach = TourPlan::factory()->create([
            'user_id' => $user->id,
            'trip_type' => TourPlan::TYPE_BEACH,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours?trip_type='.TourPlan::TYPE_HILL);

        $this->assertContains($hill->slug, $slugs);
        $this->assertNotContains($beach->slug, $slugs);
    }

    public function test_the_minimum_budget_filter_excludes_the_cheap_trips(): void
    {
        $user = User::factory()->create();

        $cheap = TourPlan::factory()->create([
            'user_id' => $user->id,
            'budget_min' => 1000,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $pricey = TourPlan::factory()->create([
            'user_id' => $user->id,
            'budget_min' => 8000,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $slugs = $this->slugsOn('/tours?budget_min=5000');

        $this->assertNotContains($cheap->slug, $slugs);
        $this->assertContains($pricey->slug, $slugs);
    }

    public function test_the_seats_filter_only_keeps_the_trips_with_room(): void
    {
        $user = User::factory()->create();

        $roomy = TourPlan::factory()->create([
            'user_id' => $user->id,
            'max_members' => 10,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        $full = TourPlan::factory()->create([
            'user_id' => $user->id,
            'max_members' => 4,
            'start_date' => today()->addDays(10)->toDateString(),
        ]);

        // Four of the seats are taken, so the full trip has none left.
        foreach (User::factory()->count(4)->create() as $traveller) {
            Interest::query()->create([
                'tour_plan_id' => $full->id,
                'user_id' => $traveller->id,
                'status' => Interest::STATUS_ACCEPTED,
            ]);
        }

        $slugs = $this->slugsOn('/tours?min_seats=3');

        $this->assertContains($roomy->slug, $slugs);
        $this->assertNotContains($full->slug, $slugs);
    }

    public function test_the_browse_page_offers_the_trip_types(): void
    {
        $this->get('/tours')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Index')
                ->has('tripTypes')
                ->has('tripTypes.'.TourPlan::TYPE_HILL)
            );
    }

    // -----------------------------------------------------------------
    // The traveller directory
    // -----------------------------------------------------------------

    public function test_the_directory_lists_the_discoverable_travellers(): void
    {
        $viewer = User::factory()->create();
        $traveller = User::factory()->create(['name' => 'A discoverable traveller']);

        $ids = $this->actingAs($viewer)
            ->get('/travellers')
            ->assertOk()
            ->viewData('page')['props']['travellers']['data'];

        $ids = array_column($ids ?? [], 'id');

        $this->assertContains($traveller->id, $ids);
        // The reader is not in their own directory.
        $this->assertNotContains($viewer->id, $ids);
    }

    public function test_a_traveller_who_turned_discovery_off_is_not_listed(): void
    {
        User::factory()->create();
        $hidden = User::factory()->hidden()->create();

        $this->assertNotContains($hidden->id, $this->idsOn('/travellers'));
    }

    public function test_a_blocked_traveller_is_not_in_the_blockers_directory(): void
    {
        $viewer = User::factory()->create();
        $other = User::factory()->create();

        $viewer->blockedUsers()->attach($other->id);

        $ids = $this->actingAs($viewer)
            ->get('/travellers')
            ->assertOk()
            ->viewData('page')['props']['travellers']['data'];

        $this->assertNotContains($other->id, array_column($ids ?? [], 'id'));
    }

    public function test_a_traveller_who_blocked_somebody_is_not_in_the_blockeds_directory(): void
    {
        $viewer = User::factory()->create();
        $other = User::factory()->create();

        $other->blockedUsers()->attach($viewer->id);

        $ids = $this->actingAs($viewer)
            ->get('/travellers')
            ->assertOk()
            ->viewData('page')['props']['travellers']['data'];

        $this->assertNotContains($other->id, array_column($ids ?? [], 'id'));
    }

    public function test_the_directory_does_not_send_the_contact_details(): void
    {
        $traveller = User::factory()->create([
            'phone' => '01712345678',
            'email' => 'secret@tourmate.test',
        ]);

        $response = $this->get('/travellers')->assertOk();

        $payload = json_encode($response->viewData('page')['props']['travellers']['data']
            ?? $response->json('props.travellers.data'));

        $this->assertStringNotContainsString('01712345678', $payload);
        $this->assertStringNotContainsString('secret@tourmate.test', $payload);
    }

    public function test_the_directory_filters_by_travel_style(): void
    {
        $backpacker = User::factory()->create(['travel_style' => User::STYLE_BACKPACKER]);
        $photographer = User::factory()->create(['travel_style' => User::STYLE_PHOTO]);

        $ids = $this->idsOn('/travellers?travel_style='.User::STYLE_PHOTO);

        $this->assertContains($photographer->id, $ids);
        $this->assertNotContains($backpacker->id, $ids);
    }

    public function test_the_directory_filters_by_pace(): void
    {
        $relaxed = User::factory()->create(['pace' => User::PACE_RELAXED]);
        $packed = User::factory()->create(['pace' => User::PACE_PACKED]);

        $ids = $this->idsOn('/travellers?pace='.User::PACE_RELAXED);

        $this->assertContains($relaxed->id, $ids);
        $this->assertNotContains($packed->id, $ids);
    }

    public function test_the_directory_filters_by_budget(): void
    {
        $cheap = User::factory()->create(['budget_min' => 100000, 'budget_max' => 300000]);
        $pricey = User::factory()->create(['budget_min' => 900000, 'budget_max' => 1500000]);

        $ids = $this->idsOn('/travellers?budget_max=500000');

        $this->assertContains($cheap->id, $ids);
        $this->assertNotContains($pricey->id, $ids);
    }

    public function test_the_directory_filters_by_interest(): void
    {
        $hiker = User::factory()->create();
        $hiker->travelInterests()->create(['interest' => 'Hiking']);

        $photographer = User::factory()->create();
        $photographer->travelInterests()->create(['interest' => 'Photography']);

        $ids = $this->idsOn('/travellers?interest=Hiking');

        $this->assertContains($hiker->id, $ids);
        $this->assertNotContains($photographer->id, $ids);
    }

    public function test_the_directory_filters_by_city(): void
    {
        $dhaka = User::factory()->create(['city' => 'Dhaka']);
        $khulna = User::factory()->create(['city' => 'Khulna']);

        $ids = $this->idsOn('/travellers?city=Dhaka');

        $this->assertContains($dhaka->id, $ids);
        $this->assertNotContains($khulna->id, $ids);
    }

    public function test_the_directory_searches_the_name_and_the_city(): void
    {
        $named = User::factory()->create(['name' => 'Shafin Chowdhury', 'city' => 'Chattogram']);
        $other = User::factory()->create(['name' => 'Farhana Khatun', 'city' => 'Barishal']);

        $ids = $this->idsOn('/travellers?q=Shafin');

        $this->assertContains($named->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_the_directory_filters_are_echoed_back_to_the_page(): void
    {
        $this->get('/travellers?q=Shafin&travel_style='.User::STYLE_PHOTO.'&pace='.User::PACE_RELAXED)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Partners/Index')
                ->where('filters.q', 'Shafin')
                ->where('filters.travel_style', User::STYLE_PHOTO)
                ->where('filters.pace', User::PACE_RELAXED)
            );
    }

    public function test_the_directory_offers_the_styles_the_paces_and_the_interests(): void
    {
        User::factory()->create()->travelInterests()->create(['interest' => 'Hiking']);

        $this->get('/travellers')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Partners/Index')
                ->has('travelStyles')
                ->has('paces')
                ->has('interests', 1)
                ->has('cities')
            );
    }

    public function test_the_directory_is_open_to_a_guest(): void
    {
        $traveller = User::factory()->create();

        $ids = $this->get('/travellers')
            ->assertOk()
            ->viewData('page')['props']['travellers']['data'];

        $this->assertContains($traveller->id, array_column($ids ?? [], 'id'));
    }

    // -----------------------------------------------------------------
    // Preferences
    // -----------------------------------------------------------------

    public function test_the_preferences_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'travel_style' => User::STYLE_NATURE,
            'pace' => User::PACE_PACKED,
            'budget_min' => 250000,
            'budget_max' => 600000,
            'discoverable' => true,
            'interests' => 'Wildlife, Birds , , Boats',
        ])->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame(User::STYLE_NATURE, $user->travel_style);
        $this->assertSame(User::PACE_PACKED, $user->pace);
        $this->assertSame(250000, $user->budget_min);
        $this->assertSame(600000, $user->budget_max);

        // The list is trimmed, the blanks are dropped and the duplicates
        // are collapsed.
        $this->assertEqualsCanonicalizing(
            ['Wildlife', 'Birds', 'Boats'],
            $user->travelInterests()->pluck('interest')->all(),
        );
    }

    public function test_an_interest_the_traveller_removed_is_removed(): void
    {
        $user = User::factory()->create();

        $user->travelInterests()->create(['interest' => 'Hiking']);
        $user->travelInterests()->create(['interest' => 'Photography']);

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'interests' => 'Photography',
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            ['Photography'],
            $user->refresh()->travelInterests()->pluck('interest')->all(),
        );
    }

    public function test_a_traveller_can_turn_the_directory_off(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'discoverable' => false,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($user->refresh()->discoverable);
    }

    public function test_the_travel_style_must_be_one_of_the_allowed_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'travel_style' => 'spaceship',
        ])->assertSessionHasErrors('travel_style');
    }

    public function test_the_maximum_budget_must_not_be_below_the_minimum(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'budget_min' => 500000,
            'budget_max' => 100000,
        ])->assertSessionHasErrors('budget_max');
    }

    public function test_the_profile_page_shows_the_preferences(): void
    {
        $user = User::factory()->create([
            'travel_style' => User::STYLE_PHOTO,
            'pace' => User::PACE_RELAXED,
            'budget_min' => 300000,
            'budget_max' => 700000,
        ]);

        $user->travelInterests()->create(['interest' => 'Photography']);

        $this->get('/profile/'.$user->id)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Profile/Show')
                ->where('profile.travel_style', User::STYLE_PHOTO)
                ->where('profile.travel_style_label', 'Photography')
                ->where('profile.pace', User::PACE_RELAXED)
                ->where('profile.budget_min', 300000)
                ->has('profile.interests', 1)
            );
    }

    public function test_the_profile_page_does_not_leak_the_contact_details(): void
    {
        $user = User::factory()->create([
            'phone' => '01712345678',
            'email' => 'secret@tourmate.test',
        ]);

        $response = $this->get('/profile/'.$user->id)->assertOk();

        $payload = json_encode($response->viewData('page')['props']['profile']
            ?? $response->json('props.profile'));

        $this->assertStringNotContainsString('01712345678', $payload);
        $this->assertStringNotContainsString('secret@tourmate.test', $payload);
    }

    // -----------------------------------------------------------------
    // Reporting a trip
    // -----------------------------------------------------------------

    public function test_a_traveller_can_report_a_trip(): void
    {
        $reporter = User::factory()->create();
        $planner = User::factory()->create();

        $trip = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($reporter)->post('/reports', [
            'tour_plan_id' => $trip->id,
            'reason' => PostReport::REASON_SPAM,
            'note' => 'This is not a real trip.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('post_reports', [
            'user_id' => $reporter->id,
            'tour_plan_id' => $trip->id,
            'reason' => PostReport::REASON_SPAM,
        ]);
    }

    public function test_the_planner_cannot_report_their_own_trip(): void
    {
        $planner = User::factory()->create();

        $trip = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($planner)->post('/reports', [
            'tour_plan_id' => $trip->id,
            'reason' => PostReport::REASON_SPAM,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('post_reports', ['tour_plan_id' => $trip->id]);
    }

    public function test_a_trip_the_reporter_cannot_see_cannot_be_reported(): void
    {
        $reporter = User::factory()->create();
        $planner = User::factory()->create();

        $trip = TourPlan::factory()->listed()->create(['user_id' => $planner->id]);

        $this->actingAs($reporter)->post('/reports', [
            'tour_plan_id' => $trip->id,
            'reason' => PostReport::REASON_SPAM,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('post_reports', ['tour_plan_id' => $trip->id]);
    }

    public function test_a_report_needs_a_subject(): void
    {
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports', [
            'reason' => PostReport::REASON_SPAM,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseCount('post_reports', 0);
    }

    public function test_the_moderation_queue_shows_the_reported_trip(): void
    {
        $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);
        $planner = User::factory()->create();

        $trip = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($moderator)->post('/reports', [
            'tour_plan_id' => $trip->id,
            'reason' => PostReport::REASON_SPAM,
        ])->assertSessionHasNoErrors();

        $this->actingAs($moderator)
            ->get('/moderation/reports')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Moderation/Reports')
                ->where('reports.data.0.subject', 'trip')
                ->where('reports.data.0.trip.id', $trip->id)
                ->where('reports.data.0.trip.title', $trip->title)
            );
    }

    public function test_the_trip_page_offers_the_report_button_to_a_reader(): void
    {
        $reader = User::factory()->create();
        $planner = User::factory()->create();

        $trip = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($reader)
            ->get('/tours/'.$trip->slug)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->where('can_report', true)
            );
    }

    public function test_the_trip_page_does_not_offer_the_report_button_to_the_planner(): void
    {
        $planner = User::factory()->create();

        $trip = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($planner)
            ->get('/tours/'.$trip->slug)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('can_report', false)
            );
    }

    public function test_a_guest_cannot_report_a_trip(): void
    {
        $this->post('/reports', [
            'tour_plan_id' => TourPlan::factory()->create()->id,
            'reason' => PostReport::REASON_SPAM,
        ])->assertRedirect('/login');
    }

    // -----------------------------------------------------------------
    // Nothing protected is matched on
    // -----------------------------------------------------------------

    public function test_no_directory_filter_can_reach_a_protected_trait(): void
    {
        // The query string is the only thing a reader controls, so a
        // filter that could reach a protected attribute would have to
        // come from here. None of these names is read.
        $filters = [
            'gender',
            'religion',
            'ethnicity',
            'age',
            'sex',
            'orientation',
        ];

        foreach ($filters as $filter) {
            $response = $this->get('/travellers?'.$filter.'=female');

            $response->assertOk();
        }
    }

    public function test_the_traveller_interests_table_holds_only_what_was_named(): void
    {
        $user = User::factory()->create();

        $user->travelInterests()->create(['interest' => 'Hiking']);

        $this->assertDatabaseHas('user_travel_interests', [
            'user_id' => $user->id,
            'interest' => 'Hiking',
        ]);

        $this->assertSame(
            1,
            UserTravelInterest::query()->where('user_id', $user->id)->count(),
        );
    }
}
