<?php

namespace Tests\Feature;

use App\Models\AccommodationListing;
use App\Models\AccommodationListingReport;
use App\Models\AccommodationProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The moderator's side, and the provider's.
 *
 * The rule this file exists to pin down: **only a moderator may
 * approve a listing or say that a price has been checked.** A provider
 * may edit their own listing, but they cannot approve it and they
 * cannot mark their own price as verified — if they could, the check
 * would be worth nothing.
 */
class AccommodationModerationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A moderator.
     */
    private function moderator(): User
    {
        return User::factory()->create(['role' => User::ROLE_MODERATOR]);
    }

    /**
     * A provider who owns their own listing.
     */
    private function providerWithListing(): array
    {
        $owner = User::factory()->create();
        $provider = AccommodationProvider::factory()->create(['user_id' => $owner->id]);

        $listing = AccommodationListing::factory()
            ->approved()
            ->withVerifiedPrice()
            ->create(['accommodation_provider_id' => $provider->id]);

        return [$owner, $provider, $listing];
    }

    // ---- The queue -----------------------------------------------------

    public function test_an_ordinary_traveller_cannot_see_the_queue(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('moderation.accommodations.index'))->assertForbidden();
    }

    public function test_a_moderator_sees_the_listings_waiting_for_a_decision(): void
    {
        $moderator = $this->moderator();

        AccommodationListing::factory()->create(['name' => 'Waiting One']);
        AccommodationListing::factory()->approved()->create(['name' => 'Already Listed']);

        $response = $this->actingAs($moderator)->get(route('moderation.accommodations.index'));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Accommodations/Admin/Index')
            ->where('status', 'pending')
            ->has('listings.data', 1)
            ->where('listings.data.0.name', 'Waiting One')
        );
    }

    public function test_the_queue_can_be_switched_to_the_listed_pile(): void
    {
        $moderator = $this->moderator();

        AccommodationListing::factory()->create(['name' => 'Waiting One']);
        AccommodationListing::factory()->approved()->create(['name' => 'Already Listed']);

        $response = $this->actingAs($moderator)->get(route('moderation.accommodations.index', ['status' => 'approved']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.name', 'Already Listed')
        );
    }

    public function test_an_unknown_status_falls_back_to_the_pending_pile(): void
    {
        $moderator = $this->moderator();

        AccommodationListing::factory()->create();

        $response = $this->actingAs($moderator)->get(route('moderation.accommodations.index', ['status' => 'nonsense']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('status', 'pending')
        );
    }

    // ---- Approving -----------------------------------------------------

    public function test_a_moderator_may_approve_a_listing(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->create();

        $this->actingAs($moderator)
            ->post(route('moderation.accommodations.approve', $listing->id))
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'is_approved' => true,
            'approved_by' => $moderator->id,
        ]);
    }

    public function test_a_provider_may_not_approve_their_own_listing(): void
    {
        [$owner, , $listing] = $this->providerWithListing();

        $this->actingAs($owner)
            ->post(route('moderation.accommodations.approve', $listing->id))
            ->assertForbidden();

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'is_approved' => true,
            'approved_by' => null,
        ]);
    }

    public function test_an_ordinary_traveller_may_not_approve_a_listing(): void
    {
        $user = User::factory()->create();
        $listing = AccommodationListing::factory()->create();

        $this->actingAs($user)
            ->post(route('moderation.accommodations.approve', $listing->id))
            ->assertForbidden();
    }

    public function test_a_moderator_may_take_a_listing_off_the_site(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($moderator)
            ->post(route('moderation.accommodations.unapprove', $listing->id))
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'is_approved' => false,
            'approved_by' => null,
        ]);
    }

    // ---- The price check -----------------------------------------------

    public function test_a_moderator_may_check_a_price(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->approved()->create([
            'price_min' => 400000,
            'price_max' => 900000,
            'price_verified' => false,
        ]);

        $this->actingAs($moderator)
            ->post(route('moderation.accommodations.verify-price', $listing->id), [
                'price_min' => 400000,
                'price_max' => 900000,
                'currency' => 'BDT',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'price_verified' => true,
        ]);
    }

    public function test_a_provider_may_not_check_their_own_price(): void
    {
        [$owner, , $listing] = $this->providerWithListing();

        $this->actingAs($owner)
            ->post(route('moderation.accommodations.verify-price', $listing->id), [
                'price_min' => 100000,
                'price_max' => 200000,
                'currency' => 'BDT',
            ])
            ->assertForbidden();

        // The price is exactly as it was before the attempt.
        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'price_min' => 400000,
            'price_max' => 900000,
        ]);
    }

    public function test_a_price_check_needs_a_sane_range(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($moderator)
            ->post(route('moderation.accommodations.verify-price', $listing->id), [
                'price_min' => 900000,
                'price_max' => 400000,
                'currency' => 'BDT',
            ])
            ->assertSessionHasErrors('price_max');

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'price_verified' => false,
        ]);
    }

    public function test_a_moderator_may_stop_showing_a_price(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->approved()->withVerifiedPrice()->create();

        $this->actingAs($moderator)
            ->post(route('moderation.accommodations.unverify-price', $listing->id))
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'price_verified' => false,
            'price_verified_at' => null,
        ]);
    }

    // ---- Removing ------------------------------------------------------

    public function test_a_moderator_may_remove_a_listing(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($moderator)
            ->delete(route('moderation.accommodations.destroy', $listing->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('accommodation_listings', ['id' => $listing->id]);
    }

    public function test_an_ordinary_traveller_may_not_remove_a_listing(): void
    {
        $user = User::factory()->create();
        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($user)
            ->delete(route('moderation.accommodations.destroy', $listing->id))
            ->assertForbidden();

        $this->assertDatabaseHas('accommodation_listings', ['id' => $listing->id]);
    }

    // ---- The reports queue ---------------------------------------------

    public function test_a_moderator_sees_the_reports_queue(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->approved()->create();

        AccommodationListingReport::query()->create([
            'accommodation_listing_id' => $listing->id,
            'user_id' => User::factory()->create()->id,
            'reason' => 'wrong_price',
            'note' => 'The rate is not what they quoted me.',
            'status' => AccommodationListingReport::STATUS_PENDING,
        ]);

        $response = $this->actingAs($moderator)->get(route('moderation.accommodation-reports.index'));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Accommodations/Admin/Reports')
            ->has('reports.data', 1)
            ->where('reports.data.0.reason_label', 'The price is wrong')
        );
    }

    public function test_an_ordinary_traveller_cannot_see_the_reports_queue(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('moderation.accommodation-reports.index'))->assertForbidden();
    }

    public function test_a_moderator_may_say_they_have_acted_on_a_report(): void
    {
        $moderator = $this->moderator();
        $listing = AccommodationListing::factory()->approved()->create();

        $report = AccommodationListingReport::query()->create([
            'accommodation_listing_id' => $listing->id,
            'user_id' => User::factory()->create()->id,
            'reason' => 'wrong_price',
            'status' => AccommodationListingReport::STATUS_PENDING,
        ]);

        $this->actingAs($moderator)
            ->patch(route('moderation.accommodation-reports.update', $report->id), [
                'status' => AccommodationListingReport::STATUS_ACTED,
                'resolution' => 'Took the listing down — the price was wrong.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listing_reports', [
            'id' => $report->id,
            'status' => AccommodationListingReport::STATUS_ACTED,
            'resolved_by' => $moderator->id,
            'resolution' => 'Took the listing down — the price was wrong.',
        ]);
    }

    // ---- The provider's own side ---------------------------------------

    public function test_a_provider_sees_their_own_listings(): void
    {
        [$owner, $provider] = $this->providerWithListing();

        $response = $this->actingAs($owner)->get(route('accommodations.provider.show', $provider->id));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Accommodations/Provider/Show')
            ->has('listings', 1)
        );
    }

    public function test_a_provider_cannot_see_another_provider(): void
    {
        $owner = User::factory()->create();
        $other = AccommodationProvider::factory()->create();

        $this->actingAs($owner)->get(route('accommodations.provider.show', $other->id))->assertForbidden();
    }

    public function test_a_provider_may_edit_their_own_listing(): void
    {
        [$owner, , $listing] = $this->providerWithListing();

        $this->actingAs($owner)
            ->patch(route('accommodations.provider.listings.update', $listing->id), [
                'name' => 'A New Name',
                'type' => 'hotel',
                'capacity' => 6,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'name' => 'A New Name',
            'capacity' => 6,
        ]);
    }

    public function test_a_provider_cannot_edit_another_provider_listing(): void
    {
        $owner = User::factory()->create();
        $listing = AccommodationListing::factory()->approved()->create();

        $this->actingAs($owner)
            ->patch(route('accommodations.provider.listings.update', $listing->id), [
                'name' => 'Hijacked',
                'type' => 'hotel',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('accommodation_listings', ['name' => 'Hijacked']);
    }

    public function test_changing_the_price_puts_it_back_in_the_queue(): void
    {
        [$owner, , $listing] = $this->providerWithListing();

        // The price is checked to begin with.
        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'price_verified' => true,
        ]);

        $this->actingAs($owner)
            ->patch(route('accommodations.provider.listings.update', $listing->id), [
                'name' => $listing->name,
                'type' => 'hotel',
                'price_min' => 500000,
                'price_max' => 800000,
            ])
            ->assertRedirect();

        // A price the provider has changed is **not** a price that has
        // been checked, so it stops being shown.
        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'price_min' => 500000,
            'price_verified' => false,
            'price_verified_at' => null,
        ]);
    }

    public function test_editing_a_listing_without_touching_the_price_keeps_the_check(): void
    {
        [$owner, , $listing] = $this->providerWithListing();

        $this->actingAs($owner)
            ->patch(route('accommodations.provider.listings.update', $listing->id), [
                'name' => 'Renamed Only',
                'type' => 'hotel',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listings', [
            'id' => $listing->id,
            'name' => 'Renamed Only',
            'price_verified' => true,
        ]);
    }

    public function test_a_new_listing_starts_unapproved_and_unchecked(): void
    {
        [$owner, $provider] = $this->providerWithListing();

        $this->actingAs($owner)
            ->post(route('accommodations.provider.listings.store', $provider->id), [
                'name' => 'A Brand New Place',
                'type' => 'homestay',
                'price_min' => 100000,
                'price_max' => 200000,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('accommodation_listings', [
            'name' => 'A Brand New Place',
            'is_approved' => false,
            'price_verified' => false,
        ]);
    }

    public function test_a_provider_cannot_add_a_listing_to_another_provider(): void
    {
        $owner = User::factory()->create();
        $other = AccommodationProvider::factory()->create();

        $this->actingAs($owner)
            ->post(route('accommodations.provider.listings.store', $other->id), [
                'name' => 'Sneaky Place',
                'type' => 'hotel',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('accommodation_listings', ['name' => 'Sneaky Place']);
    }

    // ---- The moderator adding a listing --------------------------------

    public function test_a_moderator_may_add_a_listing_on_a_provider_behalf(): void
    {
        $moderator = $this->moderator();
        $provider = AccommodationProvider::factory()->create();

        $this->actingAs($moderator)
            ->post(route('moderation.accommodations.store'), [
                'accommodation_provider_id' => $provider->id,
                'name' => 'A Listing Added For Them',
                'type' => 'hotel',
            ])
            ->assertRedirect();

        // The listing starts unapproved, like any other. The check
        // still happens.
        $this->assertDatabaseHas('accommodation_listings', [
            'name' => 'A Listing Added For Them',
            'is_approved' => false,
            'price_verified' => false,
        ]);
    }

    public function test_an_ordinary_traveller_may_not_add_a_listing(): void
    {
        $user = User::factory()->create();
        $provider = AccommodationProvider::factory()->create();

        $this->actingAs($user)
            ->post(route('moderation.accommodations.store'), [
                'accommodation_provider_id' => $provider->id,
                'name' => 'Sneaky Listing',
                'type' => 'hotel',
            ])
            ->assertForbidden();
    }
}
