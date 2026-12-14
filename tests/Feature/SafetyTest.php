<?php

namespace Tests\Feature;

use App\Models\EmergencyContact;
use App\Models\Interest;
use App\Models\LocationShare;
use App\Models\SafetyCheckin;
use App\Models\SosAlert;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The safety tools.
 *
 * **The acceptance criteria this file pins:**
 *
 * - Users can start and stop sharing.
 * - Sharing expires automatically based on server-side expiry.
 * - Only selected authorized people can view shared location.
 * - SOS messaging clearly states what it does and does not do.
 * - Sensitive data is not exposed in unauthorized API responses.
 */
class SafetyTest extends TestCase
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

    // ---- Starting and stopping --------------------------------------

    public function test_a_traveller_can_start_sharing_their_location(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $response = $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        // The page is re-rendered rather than answered with a piece of
        // JSON, so the panel is set from the server's own view of the
        // share rather than from what the browser believes it asked
        // for.
        $response->assertRedirect();

        $this->assertDatabaseHas('location_shares', [
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
            'stopped_at' => null,
        ]);

        $share = LocationShare::query()
            ->where('tour_plan_id', $tour->id)
            ->where('user_id', $traveller->id)
            ->first();

        $this->assertNotNull($share);
        $this->assertTrue($share->isActive());
        $this->assertSame(
            [$owner->id],
            $share->recipients()->pluck('users.id')->all(),
        );
    }

    public function test_a_traveller_can_stop_sharing(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($traveller)
            ->delete("/tours/{$tour->slug}/location")
            ->assertRedirect();

        $share = LocationShare::query()
            ->where('tour_plan_id', $tour->id)
            ->where('user_id', $traveller->id)
            ->first();

        $this->assertNotNull($share->stopped_at);
        $this->assertFalse($share->isActive());
    }

    /**
     * A stopped share is gone, not merely hidden. The people who were
     * told are taken off the list, so it stops being readable the
     * moment it is stopped.
     */
    public function test_a_stopped_share_is_no_longer_readable(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($traveller)->delete("/tours/{$tour->slug}/location");

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/location")
            ->assertOk()
            ->assertJsonCount(0, 'shares');
    }

    /**
     * A share is at most one row. Starting again updates the existing
     * share rather than making a second one, so there is no trail of
     * where somebody has been.
     */
    public function test_starting_a_share_again_updates_the_same_row(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        foreach ([21.9519, 22.1000] as $latitude) {
            $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
                'latitude' => $latitude,
                'longitude' => 89.1833,
                'duration' => 30,
                'recipients' => [$owner->id],
            ]);
        }

        $this->assertDatabaseCount('location_shares', 1);

        $share = LocationShare::query()->first();

        $this->assertEquals(22.1000, (float) $share->latitude);
    }

    // ---- The expiry is the server's --------------------------------

    /**
     * The browser says how long it would like; the server decides what
     * it gets. A client clock is not trusted with a safety timer.
     */
    public function test_the_expiry_is_worked_out_by_the_server(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $before = now();

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        $share = LocationShare::query()->first();

        $this->assertTrue($share->expires_at->between(
            $before->copy()->addMinutes(29),
            now()->addMinutes(31),
        ));
    }

    /**
     * A browser that asks for longer than the limit is refused rather
     * than quietly shortened. Silently shortening it would leave the
     * traveller believing they had longer than they do.
     */
    public function test_a_duration_beyond_the_limit_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/location", [
                'latitude' => 21.9519,
                'longitude' => 89.1833,
                'duration' => 100000,
                'recipients' => [$owner->id],
            ])
            ->assertSessionHasErrors('duration');

        $this->assertDatabaseCount('location_shares', 0);
    }

    /**
     * A share that has expired is not a share. The expiry is checked
     * in the query, so it cannot be seen even by somebody who was
     * named on it.
     */
    public function test_an_expired_share_is_not_readable(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        // The server's clock moves past the expiry.
        $this->travel(31)->minutes();

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/location")
            ->assertOk()
            ->assertJsonCount(0, 'shares');
    }

    // ---- Only the people who were named ---------------------------

    public function test_only_the_named_people_may_see_the_position(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);
        $stranger = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        // The person who was named sees it.
        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/location")
            ->assertOk()
            ->assertJsonCount(1, 'shares')
            ->assertJsonPath('shares.0.latitude', 21.9519);

        // The person who was not named does not — even though they are
        // on the same trip.
        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/location")
            ->assertOk()
            ->assertJsonCount(0, 'shares');
    }

    /**
     * Somebody who is not on the trip at all cannot read the position,
     * even with the link.
     */
    public function test_a_stranger_cannot_read_the_position(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);
        $stranger = User::factory()->create();

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/location")
            ->assertForbidden();
    }

    /**
     * A recipient who is not on the trip is dropped. A browser can send
     * any user id, so the server checks them against the trip.
     */
    public function test_a_recipient_who_is_not_on_the_trip_is_dropped(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);
        $stranger = User::factory()->create();

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/location", [
                'latitude' => 21.9519,
                'longitude' => 89.1833,
                'duration' => 30,
                'recipients' => [$stranger->id],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('recipients');

        $this->assertDatabaseCount('location_shares', 0);
    }

    /**
     * The reader's own share is the only one they may read without
     * being named on somebody else's.
     */
    public function test_the_traveller_may_read_their_own_share(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($traveller)
            ->get("/tours/{$tour->slug}/location/mine")
            ->assertOk()
            ->assertJsonPath('share.is_active', true)
            ->assertJsonPath('share.recipients.0.id', $owner->id);
    }

    /**
     * A share the reader may not see is never loaded, so it cannot leak
     * through a count either. The trip page carries the safety panel,
     * and the panel only carries the shares the reader was named on.
     */
    public function test_the_trip_page_carries_only_the_shares_the_reader_may_see(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);
        $stranger = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->where('safety.visible_shares', [])
                ->where('safety.my_share', null)
            );
    }

    // ---- The emergency contacts are private ------------------------

    public function test_a_traveller_can_add_an_emergency_contact(): void
    {
        $traveller = User::factory()->create();

        $this->actingAs($traveller)
            ->post('/emergency-contacts', [
                'name' => 'Ayesha',
                'phone' => '+8801700000000',
                'relationship' => 'Sister',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('emergency_contacts', [
            'user_id' => $traveller->id,
            'name' => 'Ayesha',
        ]);
    }

    public function test_a_traveller_cannot_change_somebody_elses_contact(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $contact = EmergencyContact::query()->create([
            'user_id' => $owner->id,
            'name' => 'Ayesha',
            'phone' => '+8801700000000',
            'position' => 0,
        ]);

        $this->actingAs($stranger)
            ->patch("/emergency-contacts/{$contact->id}", [
                'name' => 'Somebody else',
                'phone' => '+8801800000000',
            ])
            ->assertForbidden();

        $this->assertSame('Ayesha', $contact->fresh()->name);
    }

    public function test_a_traveller_cannot_delete_somebody_elses_contact(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $contact = EmergencyContact::query()->create([
            'user_id' => $owner->id,
            'name' => 'Ayesha',
            'phone' => '+8801700000000',
            'position' => 0,
        ]);

        $this->actingAs($stranger)
            ->delete("/emergency-contacts/{$contact->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('emergency_contacts', ['id' => $contact->id]);
    }

    /**
     * The contacts never appear on anybody else's copy of the page —
     * not in the directory, not on a public profile.
     */
    public function test_the_contacts_are_not_on_a_public_profile(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        EmergencyContact::query()->create([
            'user_id' => $owner->id,
            'name' => 'Ayesha',
            'phone' => '+8801700000000',
            'position' => 0,
        ]);

        $this->actingAs($stranger)
            ->get("/profile/{$owner->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Profile/Show')
                ->missing('profile.phone')
                ->missing('profile.emergency_contacts')
            );

        // And the raw body does not carry the number either.
        $body = $this->actingAs($stranger)->get("/profile/{$owner->id}")->getContent();

        $this->assertStringNotContainsString('+8801700000000', $body);
    }

    /**
     * The traveller's own copy of the profile does carry them — that is
     * the only place they are shown.
     */
    public function test_the_traveller_sees_their_own_contacts_on_their_profile(): void
    {
        $owner = User::factory()->create();

        EmergencyContact::query()->create([
            'user_id' => $owner->id,
            'name' => 'Ayesha',
            'phone' => '+8801700000000',
            'position' => 0,
        ]);

        $this->actingAs($owner)
            ->get('/profile')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Profile/Edit')
                ->where('contacts.0.name', 'Ayesha')
                ->where('contacts.0.phone', '+8801700000000')
            );
    }

    // ---- The check-in ----------------------------------------------

    public function test_a_traveller_can_check_in_as_safe(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/checkins", ['status' => SafetyCheckin::STATUS_SAFE])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('safety_checkins', [
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
            'status' => SafetyCheckin::STATUS_SAFE,
        ]);
    }

    /**
     * The middle answer — "I have a problem" — is the one that has to
     * work, so it is a first-class status and not a note on "safe".
     */
    public function test_a_traveller_can_check_in_with_a_problem(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/checkins", [
                'status' => SafetyCheckin::STATUS_PROBLEM,
                'note' => 'My ankle is not working.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('safety_checkins', [
            'user_id' => $traveller->id,
            'status' => SafetyCheckin::STATUS_PROBLEM,
            'note' => 'My ankle is not working.',
        ]);
    }

    /**
     * The board shows the last check-in of each person, not the whole
     * history of when they said it.
     */
    public function test_the_checkin_board_shows_the_latest_checkin_of_each_person(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/checkins", ['status' => SafetyCheckin::STATUS_PROBLEM]);

        $this->travel(2)->minutes();

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/checkins", ['status' => SafetyCheckin::STATUS_SAFE]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/checkins")
            ->assertOk()
            ->assertJsonCount(1, 'checkins')
            ->assertJsonPath('checkins.0.status', SafetyCheckin::STATUS_SAFE);
    }

    /**
     * A check-in says "I am safe". Where the person was standing is
     * their own business and is not part of what everybody sees.
     */
    public function test_a_checkin_does_not_carry_the_position(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/checkins", [
                'status' => SafetyCheckin::STATUS_SAFE,
                'latitude' => 21.9519,
                'longitude' => 89.1833,
            ])
            ->assertRedirect();

        $body = $this->actingAs($owner)->get("/tours/{$tour->slug}/checkins")->getContent();

        $this->assertStringNotContainsString('21.9519', $body);
        $this->assertStringNotContainsString('89.1833', $body);
    }

    // ---- The help button -------------------------------------------

    /**
     * The alert is saved, the named people are told, and the message
     * says plainly that nobody outside the app has been contacted.
     */
    public function test_the_sos_alert_says_that_it_does_not_call_anybody(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $response = $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/sos", [
                'note' => 'I am stuck on the trail.',
                'recipients' => [$owner->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $message = session('status');

        $this->assertStringContainsString('has not called anybody', $message);

        $this->assertDatabaseHas('sos_alerts', [
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);
    }

    public function test_the_sos_alert_needs_at_least_one_recipient(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/sos", ['recipients' => []])
            ->assertSessionHasErrors('recipients');

        $this->assertDatabaseCount('sos_alerts', 0);
    }

    public function test_a_sos_recipient_who_is_not_on_the_trip_is_dropped(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);
        $stranger = User::factory()->create();

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/sos", ['recipients' => [$stranger->id]])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sos_alerts', 0);
    }

    /**
     * The traveller can stand the alert down.
     */
    public function test_the_traveller_can_stand_the_alert_down(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/sos", [
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/sos/resolve")
            ->assertRedirect();

        $alert = SosAlert::query()->first();

        $this->assertNotNull($alert->resolved_at);
    }

    /**
     * One person's alert cannot be stood down by another. The alert
     * belongs to the person who pressed the button.
     */
    public function test_somebody_else_cannot_stand_the_alert_down(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);
        $other = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/sos", [
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($other)
            ->post("/tours/{$tour->slug}/sos/resolve")
            ->assertRedirect();

        $this->assertNull(SosAlert::query()->first()->resolved_at);
    }

    /**
     * The alert's own page carries the same honesty as the button, and
     * the numbers the reader may need.
     */
    public function test_the_sos_page_carries_the_numbers_and_the_alerts(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/sos", [
                'note' => 'I am stuck on the trail.',
                'recipients' => [$owner->id],
            ]);

        $this->actingAs($traveller)
            ->get("/tours/{$tour->slug}/sos")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Safety/Sos')
                ->where('resources.country_code', 'BD')
                ->has('resources.emergency')
                ->where('alerts.0.note', 'I am stuck on the trail.')
                ->where('alerts.0.is_resolved', false)
                ->etc()
            );
    }

    /**
     * The help page is only for the people on the trip. A visitor may
     * read the numbers on the public page, but may not send an alert
     * on somebody else's trip.
     */
    public function test_a_stranger_cannot_reach_the_sos_page(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/sos")
            ->assertForbidden();
    }

    // ---- The emergency numbers --------------------------------------

    /**
     * The emergency numbers are public. The last thing a traveller
     * should have to do in a strange place is sign in.
     */
    public function test_the_emergency_numbers_are_public(): void
    {
        $this->get('/emergency')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Emergency/Index')
                ->where('resources.country_code', 'BD')
                ->where('resources.needs_review', false)
                ->etc()
            );
    }

    /**
     * The numbers carry the date they were last checked and where they
     * came from. A traveller in a strange place is entitled to know.
     */
    public function test_the_emergency_numbers_carry_their_date_and_source(): void
    {
        $this->get('/emergency')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Emergency/Index')
                ->where('resources.reviewed_at', '2026-06-01')
                ->has('resources.source')
                ->etc()
            );
    }

    /**
     * A destination picks the country the numbers are for.
     */
    public function test_the_emergency_numbers_follow_the_destination(): void
    {
        $this->get('/emergency?destination=Pokhara')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Emergency/Index')
                ->where('resources.country_code', 'NP')
                ->where('resources.country_name', 'Nepal')
                ->etc()
            );
    }

    /**
     * A place we do not recognise falls back to the default country,
     * and the page says which one it used — so nobody is left thinking
     * the numbers are for somewhere else.
     */
    public function test_an_unknown_destination_falls_back_and_says_so(): void
    {
        $this->get('/emergency?destination=Atlantis')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Emergency/Index')
                ->where('resources.country_code', 'BD')
                ->where('resources.country_name', 'Bangladesh')
                ->etc()
            );
    }

    /**
     * A resource with no number says so rather than being quietly
     * dropped — a gap in the table is worse than an honest admission.
     *
     * Bangladesh has no single national mountain rescue number, and
     * the entry says exactly that instead of inventing one.
     */
    public function test_a_resource_with_no_number_says_so(): void
    {
        $this->get('/emergency')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Emergency/Index')
                ->where('resources.resources.3.label', 'Mountain rescue')
                ->where('resources.resources.3.has_number', false)
                ->where('resources.resources.3.number', null)
                ->etc()
            );
    }

    // ---- The trip's own emergency panel -----------------------------

    public function test_the_trip_page_carries_the_emergency_numbers(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->where('safety.resources.country_code', 'BD')
                ->etc()
            );
    }

    /**
     * The safety panel is only offered to the people on the trip. A
     * visitor may read the numbers, but they cannot check in or share
     * a position.
     */
    public function test_a_stranger_cannot_check_in(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/checkins", ['status' => SafetyCheckin::STATUS_SAFE])
            ->assertForbidden();

        $this->assertDatabaseCount('safety_checkins', 0);
    }

    public function test_a_stranger_cannot_start_a_share(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/location", [
                'latitude' => 21.9519,
                'longitude' => 89.1833,
                'duration' => 30,
                'recipients' => [$owner->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('location_shares', 0);
    }

    public function test_a_guest_cannot_reach_the_checkins(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->get("/tours/{$tour->slug}/checkins")
            ->assertRedirect(route('login'));
    }

    // ---- The data goes when the trip goes ---------------------------

    /**
     * The trip uses SoftDeletes, so the foreign keys never cascade and
     * every child row has to be cleared by hand.
     */
    public function test_deleting_a_trip_removes_its_safety_rows(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ]);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/checkins", [
            'status' => SafetyCheckin::STATUS_SAFE,
        ]);

        $this->actingAs($traveller)->post("/tours/{$tour->slug}/sos", [
            'recipients' => [$owner->id],
        ]);

        $this->assertDatabaseCount('location_shares', 1);
        $this->assertDatabaseCount('safety_checkins', 1);
        $this->assertDatabaseCount('sos_alerts', 1);

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}")
            ->assertRedirect();

        $this->assertDatabaseCount('location_shares', 0);
        $this->assertDatabaseCount('safety_checkins', 0);
        $this->assertDatabaseCount('sos_alerts', 0);
        $this->assertDatabaseCount('location_share_recipients', 0);
        $this->assertDatabaseCount('sos_alert_recipients', 0);
    }

    // ---- The rate limits --------------------------------------------

    /**
     * The help button is the one place where a rate limit must not get
     * in the way. A person in trouble pressing "help" and being told to
     * wait is a failure of the feature.
     *
     * The limit is deliberately generous — thirty an hour. It exists
     * only to stop a script filling the queue with thousands of
     * alerts, and no real person will ever reach it.
     */
    public function test_the_help_button_is_not_locked_by_a_tight_rate_limit(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        // Well past what a person would ever press, and it still works.
        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($traveller)->post("/tours/{$tour->slug}/sos", [
                'recipients' => [$owner->id],
            ]);
        }

        $this->assertDatabaseCount('sos_alerts', 30);
    }

    /**
     * Location sharing is limited, because a position is the most
     * sensitive thing in the app.
     */
    public function test_the_location_share_is_rate_limited(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $payload = [
            'latitude' => 21.9519,
            'longitude' => 89.1833,
            'duration' => 30,
            'recipients' => [$owner->id],
        ];

        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($traveller)->post("/tours/{$tour->slug}/location", $payload);
        }

        $response = $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/location", $payload);

        $response->assertStatus(429);
    }
}
