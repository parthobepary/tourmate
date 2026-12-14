<?php

namespace Tests\Feature;

use App\Models\AccommodationListing;
use App\Models\AccommodationListingReport;
use App\Models\AccommodationProvider;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Finding somewhere to stay.
 *
 * The rules this file exists to pin down:
 *
 * - **A price is shown only when a moderator has checked it.** An
 *   unchecked price is stored and never displayed.
 * - **A sponsored listing is labelled**, never dressed up as an
 *   organic result.
 * - **The app never shows a booking.** A shortlist is a shortlist.
 * - **A provider cannot approve their own listing and cannot mark
 *   their own price as checked** — that check is a moderator's job, or
 *   it is worth nothing.
 */
class AccommodationSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A listing a traveller can see, with a checked price.
     */
    private function visibleListing(array $attributes = []): AccommodationListing
    {
        return AccommodationListing::factory()
            ->approved()
            ->withVerifiedPrice()
            ->create($attributes);
    }

    public function test_guests_can_search_for_a_place_to_stay(): void
    {
        $this->visibleListing(['name' => 'Hotel Valley View', 'destination' => 'Sreemangal', 'rating' => 3.5]);
        $this->visibleListing(['name' => 'Hotel Sea View', 'destination' => "Cox's Bazar", 'rating' => 4.5]);

        $response = $this->get(route('accommodations.index'));

        $response->assertOk();

        // The results are ordered by rating, so the better-rated one
        // comes first — the test names the ratings so the order is
        // pinned rather than left to the random factory.
        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Accommodations/Index')
            ->has('listings', 2)
            ->where('listings.0.name', 'Hotel Sea View')
        );
    }

    public function test_an_unapproved_listing_is_not_in_the_search(): void
    {
        AccommodationListing::factory()->withVerifiedPrice()->create(['name' => 'Hidden Hotel']);

        $this->visibleListing(['name' => 'Visible Hotel']);

        $response = $this->get(route('accommodations.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings', 1)
            ->where('listings.0.name', 'Visible Hotel')
        );
    }

    public function test_a_direct_link_to_an_unapproved_listing_is_a_404(): void
    {
        $listing = AccommodationListing::factory()->create();

        $this->get(route('accommodations.show', $listing->slug))->assertNotFound();
    }

    public function test_an_unchecked_price_is_not_shown(): void
    {
        $listing = $this->visibleListing(['name' => 'Quiet Hotel']);

        // The price is dropped from the flag, so the row keeps its
        // numbers but the page has nothing to show.
        $listing->update(['price_verified' => false, 'price_verified_at' => null]);

        $response = $this->get(route('accommodations.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('listings.0.price', null)
        );
    }

    public function test_a_checked_price_is_shown(): void
    {
        $this->visibleListing(['price_min' => 250000, 'price_max' => 400000]);

        $response = $this->get(route('accommodations.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings.0.price')
            ->where('listings.0.price.price_min', '৳ 2,500.00')
            ->where('listings.0.price.price_max', '৳ 4,000.00')
        );
    }

    public function test_a_sponsored_listing_is_labelled(): void
    {
        $this->visibleListing(['is_sponsored' => true]);

        $response = $this->get(route('accommodations.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('listings.0.is_sponsored', true)
        );
    }

    public function test_the_search_filters_by_destination(): void
    {
        $this->visibleListing(['name' => 'Hill Hotel', 'destination' => 'Sreemangal']);
        $this->visibleListing(['name' => 'Beach Hotel', 'destination' => "Cox's Bazar"]);

        $response = $this->get(route('accommodations.index', ['destination' => 'Sreemangal']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings', 1)
            ->where('listings.0.name', 'Hill Hotel')
        );
    }

    public function test_the_search_filters_by_type(): void
    {
        $this->visibleListing(['name' => 'A Resort', 'type' => 'resort']);
        $this->visibleListing(['name' => 'A Hostel', 'type' => 'hostel']);

        $response = $this->get(route('accommodations.index', ['type' => 'hostel']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings', 1)
            ->where('listings.0.name', 'A Hostel')
        );
    }

    public function test_the_search_filters_by_capacity(): void
    {
        $this->visibleListing(['name' => 'Small Place', 'capacity' => 2]);
        $this->visibleListing(['name' => 'Big Place', 'capacity' => 12]);

        $response = $this->get(route('accommodations.index', ['capacity' => 6]));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings', 1)
            ->where('listings.0.name', 'Big Place')
        );
    }

    public function test_the_search_filters_by_amenity(): void
    {
        $this->visibleListing(['name' => 'Pool Place', 'amenities' => ['wifi', 'pool']]);
        $this->visibleListing(['name' => 'No Pool Place', 'amenities' => ['wifi']]);

        $response = $this->get(route('accommodations.index', ['amenities' => 'pool']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings', 1)
            ->where('listings.0.name', 'Pool Place')
        );
    }

    public function test_the_budget_filter_only_sees_checked_prices(): void
    {
        // A checked price over the budget — hidden.
        $this->visibleListing(['name' => 'Expensive Hotel', 'price_min' => 900000, 'price_max' => 1200000]);

        // A checked price under the budget — shown.
        $this->visibleListing(['name' => 'Cheap Hotel', 'price_min' => 100000, 'price_max' => 200000]);

        // An unchecked price. Nobody knows what it costs, so the budget
        // filter cannot rule it out — it is not hidden by a filter it
        // cannot be judged against.
        $unchecked = $this->visibleListing(['name' => 'Unknown Hotel']);
        $unchecked->update(['price_verified' => false, 'price_verified_at' => null]);

        $response = $this->get(route('accommodations.index', ['budget' => 300000]));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings', 2)
        );
    }

    public function test_an_unknown_amenity_in_the_url_is_ignored(): void
    {
        $this->visibleListing(['name' => 'Any Hotel']);

        $response = $this->get(route('accommodations.index', ['amenities' => 'helicopter_pad']));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings', 1)
        );
    }

    public function test_the_search_page_lists_the_destinations_it_has(): void
    {
        $this->visibleListing(['destination' => 'Sreemangal', 'locality' => 'Sreemangal']);
        $this->visibleListing(['destination' => 'Chattogram', 'locality' => 'Chattogram']);

        $response = $this->get(route('accommodations.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('destinations.0', 'Chattogram')
            ->where('destinations.1', 'Sreemangal')
            ->where('localities.0', 'Chattogram')
        );
    }

    public function test_the_detail_page_shows_the_price_and_the_provider(): void
    {
        $provider = AccommodationProvider::factory()->create(['name' => 'Valley Hotels']);
        $listing = $this->visibleListing([
            'accommodation_provider_id' => $provider->id,
            'name' => 'Hotel Valley View',
            'price_min' => 180000,
            'price_max' => 320000,
        ]);

        $response = $this->get(route('accommodations.show', $listing->slug));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Accommodations/Show')
            ->where('listing.name', 'Hotel Valley View')
            ->where('listing.price.price_min', '৳ 1,800.00')
            ->where('listing.provider.name', 'Valley Hotels')
            ->has('reportReasons')
        );
    }

    public function test_the_detail_page_does_not_call_the_link_a_booking(): void
    {
        $listing = $this->visibleListing();

        $response = $this->get(route('accommodations.show', $listing->slug));

        $response->assertOk();

        // The page sends the property's own booking link, and the
        // wording says where it goes. It never claims a booking has
        // been made — there is no confirmation, no reference and no
        // date, because the app does not book anything.
        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('listing.booking_url', 'https://example.com/book')
            ->where('listing.has_booking_link', true)
            ->missing('listing.booking_reference')
            ->missing('listing.confirmation_code')
            ->missing('listing.booked_until')
        );
    }

    public function test_a_traveller_can_report_a_listing(): void
    {
        $user = User::factory()->create();
        $listing = $this->visibleListing();

        $response = $this->actingAs($user)->post(
            route('accommodations.reports.store', $listing->id),
            ['reason' => 'wrong_price', 'note' => 'The rate is not what they quoted me.'],
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('accommodation_listing_reports', [
            'accommodation_listing_id' => $listing->id,
            'user_id' => $user->id,
            'reason' => 'wrong_price',
        ]);
    }

    public function test_a_report_needs_a_reason_the_app_knows(): void
    {
        $user = User::factory()->create();
        $listing = $this->visibleListing();

        $this->actingAs($user)->post(
            route('accommodations.reports.store', $listing->id),
            ['reason' => 'because'],
        )->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('accommodation_listing_reports', 0);
    }

    public function test_a_provider_cannot_report_their_own_listing(): void
    {
        $provider = AccommodationProvider::factory()->create();
        $listing = $this->visibleListing(['accommodation_provider_id' => $provider->id]);

        $owner = User::factory()->create();
        $provider->update(['user_id' => $owner->id]);

        $this->actingAs($owner)->post(
            route('accommodations.reports.store', $listing->id),
            ['reason' => 'spam'],
        )->assertForbidden();

        $this->assertDatabaseCount('accommodation_listing_reports', 0);
    }
}
