<?php

namespace Tests\Feature;

use App\Models\GuideProfile;
use App\Models\GuideReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Finding a local guide.
 *
 * The rules this file exists to pin down:
 *
 * - **The app never certifies a person.** There is no background check
 *   and no identity verification, so a guide is never shown as
 *   "verified". What a moderator approves is the *listing*.
 * - **A rate is shown only when a moderator has checked it.** An
 *   unchecked rate is stored and never displayed.
 * - **Contact details are protected.** A traveller cannot read a
 *   guide's phone number until the guide has accepted their request.
 */
class GuideSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A guide a traveller can see, with a checked rate.
     */
    private function visibleGuide(array $attributes = []): GuideProfile
    {
        return GuideProfile::factory()
            ->approved()
            ->withVerifiedRate()
            ->create($attributes);
    }

    public function test_guests_can_search_for_a_guide(): void
    {
        $this->visibleGuide(['name' => 'Rahim Uddoullah', 'rating' => 4.5]);
        $this->visibleGuide(['name' => 'Salma Begum', 'rating' => 3.5]);

        $response = $this->get(route('guides.index'));

        $response->assertOk();

        // The results are ordered by rating, so the better-rated guide
        // comes first — the test names the ratings so the order is
        // pinned rather than left to the random factory.
        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Guides/Index')
            ->has('guides', 2)
            ->where('guides.0.name', 'Rahim Uddoullah')
        );
    }

    public function test_an_unapproved_guide_is_not_in_the_search(): void
    {
        GuideProfile::factory()->withVerifiedRate()->create(['name' => 'Hidden Guide']);

        $this->visibleGuide(['name' => 'Visible Guide']);

        $response = $this->get(route('guides.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides', 1)
            ->where('guides.0.name', 'Visible Guide')
        );
    }

    public function test_a_direct_link_to_an_unapproved_guide_is_a_404(): void
    {
        $guide = GuideProfile::factory()->create();

        $this->get(route('guides.show', $guide->slug))->assertNotFound();
    }

    public function test_the_search_filters_by_destination(): void
    {
        $this->visibleGuide(['name' => 'Hill Guide', 'destinations' => ['Sreemangal']]);
        $this->visibleGuide(['name' => 'Beach Guide', 'destinations' => ["Cox's Bazar"]]);

        $response = $this->get(route('guides.index', ['destination' => 'Sreemangal']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides', 1)
            ->where('guides.0.name', 'Hill Guide')
        );
    }

    public function test_the_search_filters_by_language(): void
    {
        $this->visibleGuide(['name' => 'English Guide', 'languages' => ['english']]);
        $this->visibleGuide(['name' => 'Japanese Guide', 'languages' => ['japanese']]);

        $response = $this->get(route('guides.index', ['language' => 'japanese']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides', 1)
            ->where('guides.0.name', 'Japanese Guide')
        );
    }

    public function test_the_search_filters_by_speciality(): void
    {
        $this->visibleGuide(['name' => 'Bird Guide', 'specialities' => ['birding']]);
        $this->visibleGuide(['name' => 'Food Guide', 'specialities' => ['food']]);

        $response = $this->get(route('guides.index', ['speciality' => 'birding']));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides', 1)
            ->where('guides.0.name', 'Bird Guide')
        );
    }

    public function test_the_search_filters_by_experience(): void
    {
        $this->visibleGuide(['name' => 'New Guide', 'years_experience' => 1]);
        $this->visibleGuide(['name' => 'Old Guide', 'years_experience' => 15]);

        $response = $this->get(route('guides.index', ['min_experience' => 10]));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides', 1)
            ->where('guides.0.name', 'Old Guide')
        );
    }

    public function test_the_rate_filter_only_sees_checked_rates(): void
    {
        // A checked rate over the budget — hidden.
        $this->visibleGuide(['name' => 'Expensive Guide', 'rate_min' => 2000000, 'rate_max' => 3000000]);

        // A checked rate under the budget — shown.
        $this->visibleGuide(['name' => 'Affordable Guide', 'rate_min' => 300000, 'rate_max' => 600000]);

        // An unchecked rate. Nobody knows what they charge, so the
        // filter cannot rule them out — they are not hidden by a filter
        // they cannot be judged against.
        $unchecked = $this->visibleGuide(['name' => 'Unknown Guide']);
        $unchecked->update(['rate_verified' => false, 'rate_verified_at' => null]);

        $response = $this->get(route('guides.index', ['max_rate' => 1000000]));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides', 2)
        );
    }

    public function test_an_unchecked_rate_is_not_shown(): void
    {
        $guide = $this->visibleGuide(['name' => 'Quiet Guide']);

        // The rate is dropped from the flag, so the row keeps its
        // numbers but the page has nothing to show.
        $guide->update(['rate_verified' => false, 'rate_verified_at' => null]);

        $response = $this->get(route('guides.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('guides.0.rate', null)
        );
    }

    public function test_a_checked_rate_is_shown(): void
    {
        $this->visibleGuide(['rate_min' => 800000, 'rate_max' => 1500000]);

        $response = $this->get(route('guides.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides.0.rate')
            ->where('guides.0.rate.rate_min', '৳ 8,000.00')
            ->where('guides.0.rate.rate_max', '৳ 15,000.00')
        );
    }

    public function test_an_unknown_language_in_the_url_is_ignored(): void
    {
        $this->visibleGuide(['name' => 'Any Guide']);

        $response = $this->get(route('guides.index', ['language' => 'martian']));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('guides', 1)
        );
    }

    public function test_the_search_page_lists_the_destinations_it_has(): void
    {
        $this->visibleGuide(['destinations' => ['Sreemangal']]);
        $this->visibleGuide(['destinations' => ['Chattogram']]);

        $response = $this->get(route('guides.index'));

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('destinations.0', 'Chattogram')
            ->where('destinations.1', 'Sreemangal')
        );
    }

    public function test_the_detail_page_shows_the_guide(): void
    {
        $guide = $this->visibleGuide([
            'name' => 'Rahim Uddoullah',
            'bio' => 'I have walked the hills for twenty years.',
            'years_experience' => 20,
        ]);

        $response = $this->get(route('guides.show', $guide->slug));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Guides/Show')
            ->where('guide.name', 'Rahim Uddoullah')
            ->where('guide.bio', 'I have walked the hills for twenty years.')
            ->where('guide.rate.rate_min', '৳ 5,000.00')
        );
    }

    public function test_the_detail_page_does_not_claim_the_guide_was_checked(): void
    {
        $guide = $this->visibleGuide();

        $response = $this->get(route('guides.show', $guide->slug));

        $response->assertOk();

        // The app does not run background checks and does not verify
        // identity, so there is no "verified guide" anywhere on the
        // page. What exists is the approval of the *listing*.
        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->missing('guide.is_identity_verified')
            ->missing('guide.background_checked')
            ->missing('guide.is_verified')
        );
    }

    public function test_a_traveller_cannot_see_the_contact_details(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide([
            'phone' => '+8801711111111',
            'email' => 'guide@example.com',
        ]);

        $response = $this->actingAs($user)->get(route('guides.show', $guide->slug));

        $response->assertOk();

        // The contact details never leave the server until the guide
        // has accepted a request.
        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('contact', null)
        );
    }

    public function test_a_guest_cannot_see_the_contact_details(): void
    {
        $guide = $this->visibleGuide(['phone' => '+8801711111111']);

        $response = $this->get(route('guides.show', $guide->slug));

        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('contact', null)
        );
    }

    public function test_a_traveller_can_report_a_guide(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide();

        $this->actingAs($user)->post(
            route('guides.reports.store', $guide->slug),
            ['kind' => 'listing', 'reason' => 'fake_identity', 'note' => 'This is not who they say they are.'],
        )->assertRedirect();

        $this->assertDatabaseHas('guide_reports', [
            'guide_profile_id' => $guide->id,
            'user_id' => $user->id,
            'reason' => 'fake_identity',
            'kind' => 'listing',
        ]);
    }

    public function test_a_report_needs_a_reason_the_app_knows(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide();

        $this->actingAs($user)->post(
            route('guides.reports.store', $guide->slug),
            ['kind' => 'listing', 'reason' => 'because'],
        )->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('guide_reports', 0);
    }

    public function test_a_guide_cannot_report_themselves(): void
    {
        $owner = User::factory()->create();
        $guide = GuideProfile::factory()->approved()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->post(
            route('guides.reports.store', $guide->slug),
            ['kind' => 'listing', 'reason' => 'spam'],
        )->assertForbidden();

        $this->assertDatabaseCount('guide_reports', 0);
    }

    public function test_a_dispute_is_kept_apart_from_a_listing_report(): void
    {
        $user = User::factory()->create();
        $guide = $this->visibleGuide();

        $this->actingAs($user)->post(
            route('guides.reports.store', $guide->slug),
            ['kind' => 'dispute', 'reason' => 'unsafe', 'note' => 'The trip was not what was agreed.'],
        )->assertRedirect();

        $this->assertDatabaseHas('guide_reports', [
            'guide_profile_id' => $guide->id,
            'kind' => 'dispute',
            'reason' => 'unsafe',
        ]);
    }

    public function test_the_report_model_knows_its_reasons(): void
    {
        $this->assertArrayHasKey('fake_identity', GuideReport::reasonLabels());
        $this->assertArrayHasKey('dispute', GuideReport::kindLabels());
    }
}
