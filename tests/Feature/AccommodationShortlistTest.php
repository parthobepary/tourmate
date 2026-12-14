<?php

namespace Tests\Feature;

use App\Models\AccommodationListing;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * A trip's shortlist of places to stay.
 *
 * The rule this file exists to pin down: **a shortlist is not a
 * booking.** Nothing on the list reserves a room, and the page says so
 * in as many words.
 */
class AccommodationShortlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_planner_can_put_a_place_on_the_trip_shortlist(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $listing = AccommodationListing::factory()->approved()->withVerifiedPrice()->create();

        $this->actingAs($user)->post(
            route('tours.accommodations.store', $tour->slug),
            ['accommodation_listing_id' => $listing->id, 'note' => 'For the first night.'],
        )->assertRedirect();

        $this->assertDatabaseHas('tour_accommodations', [
            'tour_plan_id' => $tour->id,
            'accommodation_listing_id' => $listing->id,
            'note' => 'For the first night.',
        ]);
    }

    public function test_a_stranger_cannot_put_a_place_on_the_shortlist(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($stranger)->post(
            route('tours.accommodations.store', $tour->slug),
            ['accommodation_listing_id' => $listing->id],
        )->assertForbidden();

        $this->assertDatabaseCount('tour_accommodations', 0);
    }

    public function test_an_unapproved_place_cannot_be_shortlisted(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $listing = AccommodationListing::factory()->create();

        $this->actingAs($user)->post(
            route('tours.accommodations.store', $tour->slug),
            ['accommodation_listing_id' => $listing->id],
        );

        $this->assertDatabaseCount('tour_accommodations', 0);
    }

    public function test_a_place_cannot_be_shortlisted_twice(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($user)->post(
            route('tours.accommodations.store', $tour->slug),
            ['accommodation_listing_id' => $listing->id],
        );

        $this->actingAs($user)->post(
            route('tours.accommodations.store', $tour->slug),
            ['accommodation_listing_id' => $listing->id],
        );

        $this->assertDatabaseCount('tour_accommodations', 1);
    }

    public function test_a_place_can_be_taken_off_the_shortlist(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($user)->post(
            route('tours.accommodations.store', $tour->slug),
            ['accommodation_listing_id' => $listing->id],
        );

        $this->actingAs($user)->delete(
            route('tours.accommodations.destroy', [$tour->slug, $listing->id]),
        )->assertRedirect();

        $this->assertDatabaseCount('tour_accommodations', 0);
    }

    public function test_the_trip_page_lists_the_shortlist(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $listing = AccommodationListing::factory()->approved()->withVerifiedPrice()->create([
            'name' => 'Hotel Valley View',
        ]);

        $tour->accommodations()->create([
            'accommodation_listing_id' => $listing->id,
            'position' => 0,
        ]);

        $response = $this->actingAs($user)->get(route('tours.show', $tour->slug));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('accommodations', 1)
            ->where('accommodations.0.name', 'Hotel Valley View')
            ->where('accommodations.0.price.price_min', '৳ 4,000.00')
        );
    }

    public function test_the_shortlist_carries_no_booking(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $listing = AccommodationListing::factory()->approved()->create();

        $tour->accommodations()->create([
            'accommodation_listing_id' => $listing->id,
            'position' => 0,
        ]);

        $response = $this->actingAs($user)->get(route('tours.show', $tour->slug));

        $response->assertOk();

        // Nothing on the shortlist reserves a room. There is no
        // confirmation, no reference and no date.
        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->missing('accommodations.0.booking_reference')
            ->missing('accommodations.0.confirmation_code')
            ->missing('accommodations.0.booked_until')
        );
    }

    public function test_the_comparison_lists_the_shortlist_side_by_side(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $first = AccommodationListing::factory()->approved()->withVerifiedPrice()->create(['name' => 'First Place']);
        $second = AccommodationListing::factory()->approved()->create(['name' => 'Second Place']);

        $tour->accommodations()->create([
            'accommodation_listing_id' => $first->id,
            'position' => 0,
        ]);

        $tour->accommodations()->create([
            'accommodation_listing_id' => $second->id,
            'position' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('tours.accommodations.compare', $tour->slug));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Accommodations/Compare')
            ->has('listings', 2)
            ->where('listings.0.name', 'First Place')
            ->where('listings.0.price.price_min', '৳ 4,000.00')
            // The second place has no checked price, so the comparison
            // shows nothing for it rather than a made-up number.
            ->where('listings.1.price', null)
        );
    }

    public function test_a_stranger_cannot_see_the_comparison(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id, 'visibility' => 'private']);

        $this->actingAs($stranger)
            ->get(route('tours.accommodations.compare', $tour->slug))
            ->assertNotFound();
    }
}
