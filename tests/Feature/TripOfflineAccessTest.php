<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\TripDocument;
use App\Models\TripOfflineBundle;
use App\Models\User;
use App\Support\OfflineBundle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The trip's offline bundle.
 *
 * The rules this file exists to pin down:
 *
 * - **The bundle holds a plan, never an identity.** A passport scan is
 *   never in it, whatever the browser asks for.
 * - **The bundle expires.** After the window it is stale, and the
 *   stale state is visible.
 * - **The server decides the expiry, not the client.**
 * - **A sign-out throws the bundle away.**
 */
class TripOfflineAccessTest extends TestCase
{
    use RefreshDatabase;

    private function trip(?User $owner = null): TourPlan
    {
        return TourPlan::factory()->create([
            'user_id' => ($owner ?? User::factory()->create())->id,
        ]);
    }

    private function member(TourPlan $tour): User
    {
        $user = User::factory()->create();

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $user->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        return $user;
    }

    public function test_the_bundle_carries_the_trips_plan(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertOk()
            ->assertJsonPath('trip.slug', $tour->slug)
            ->assertJsonStructure([
                'revision',
                'generated_at',
                'expires_at',
                'trip' => ['id', 'slug', 'title', 'destination', 'start_date', 'end_date'],
                'itinerary',
                'places',
                'tasks',
                'checklist',
                'documents',
                'withheld_document_count',
            ]);
    }

    public function test_a_stranger_cannot_ask_for_the_bundle(): void
    {
        $tour = $this->trip();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertForbidden();
    }

    public function test_an_identity_document_is_never_in_the_bundle(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        // A passport, and a ticket that may be cached.
        TripDocument::factory()->identity()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'is_offline_enabled' => true,
        ]);

        TripDocument::factory()->ticket()->offlineEnabled()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertOk();

        $documents = $response->json('documents');

        // **The passport is not there**, even though the row asked for
        // it and even though the browser asked for it.
        $this->assertCount(1, $documents);
        $this->assertSame(TripDocument::CATEGORY_TICKET, $documents[0]['category']);

        // And the page is told how many were left out, so the list is
        // not quietly shorter than it should be.
        $this->assertSame(1, $response->json('withheld_document_count'));
    }

    public function test_the_bundle_never_carries_a_file_path(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        TripDocument::factory()->ticket()->offlineEnabled()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertOk();

        $document = $response->json('documents.0');

        // The metadata only. The file is fetched through the
        // authorised route when there is a signal.
        $this->assertArrayNotHasKey('path', $document);
        $this->assertArrayNotHasKey('url', $document);
    }

    public function test_a_document_that_was_not_asked_for_is_not_in_the_bundle(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        TripDocument::factory()->ticket()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'is_offline_enabled' => false,
        ]);

        $this->actingAs($owner)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertOk()
            ->assertJsonPath('documents', []);
    }

    public function test_a_document_of_another_trip_is_not_in_the_bundle(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $otherTour = $this->trip();

        TripDocument::factory()->ticket()->offlineEnabled()->create([
            'tour_plan_id' => $otherTour->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertOk()
            ->assertJsonPath('documents', []);
    }

    public function test_the_bundle_carries_an_expiry(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $response = $this->actingAs($owner)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertOk();

        $generated = new \DateTimeImmutable($response->json('generated_at'));
        $expires = new \DateTimeImmutable($response->json('expires_at'));

        $this->assertSame(
            OfflineBundle::FRESH_HOURS,
            (int) round(($expires->getTimestamp() - $generated->getTimestamp()) / 3600)
        );
    }

    public function test_syncing_records_the_bundle_and_the_server_owns_the_expiry(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)
            ->post(route('tours.offline.sync', $tour->slug), ['revision' => 'abc123'])
            ->assertOk()
            ->assertJsonPath('bundle.revision', 'abc123')
            ->assertJsonPath('bundle.is_stale', false)
            ->assertJsonPath('fresh_hours', OfflineBundle::FRESH_HOURS);

        $bundle = TripOfflineBundle::query()->firstOrFail();

        $this->assertNotNull($bundle->synced_at);
        $this->assertNotNull($bundle->expires_at);

        // The server decides the expiry — the client never sends one.
        $this->assertSame(
            OfflineBundle::FRESH_HOURS,
            (int) round(($bundle->expires_at->getTimestamp() - $bundle->synced_at->getTimestamp()) / 3600)
        );
    }

    public function test_a_bundle_that_has_expired_is_stale(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)
            ->post(route('tours.offline.sync', $tour->slug), ['revision' => 'abc123'])
            ->assertOk();

        // The window passes.
        $bundle = TripOfflineBundle::query()->firstOrFail();
        $bundle->expires_at = now()->subMinute();
        $bundle->save();

        $this->actingAs($owner)
            ->get(route('tours.offline.status', $tour->slug))
            ->assertOk()
            ->assertJsonPath('bundle.is_stale', true);
    }

    public function test_a_bundle_made_before_the_plan_changed_is_behind(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)
            ->post(route('tours.offline.sync', $tour->slug), ['revision' => 'an-old-revision'])
            ->assertOk();

        // The trip's own plan changed.
        $tour->update(['title' => 'A different trip']);

        $this->actingAs($owner)
            ->get(route('tours.offline.status', $tour->slug))
            ->assertOk()
            ->assertJsonPath('is_behind', true);
    }

    public function test_a_fresh_bundle_is_not_behind(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $revision = OfflineBundle::revision($tour);

        $this->actingAs($owner)
            ->post(route('tours.offline.sync', $tour->slug), ['revision' => $revision])
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('tours.offline.status', $tour->slug))
            ->assertOk()
            ->assertJsonPath('is_behind', false);
    }

    public function test_clearing_the_bundle_forgets_it(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)
            ->post(route('tours.offline.sync', $tour->slug), ['revision' => 'abc123'])
            ->assertOk();

        $this->assertDatabaseCount('trip_offline_bundles', 1);

        $this->actingAs($owner)
            ->delete(route('tours.offline.destroy', $tour->slug))
            ->assertOk()
            ->assertJsonPath('cleared', true);

        // The server's note of the bundle is gone, so the next device
        // does not inherit a "synced" claim that is not true of it.
        $this->assertDatabaseCount('trip_offline_bundles', 0);
    }

    public function test_clearing_the_bundle_leaves_another_travellers_alone(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $traveller = $this->member($tour);

        $this->actingAs($traveller)
            ->post(route('tours.offline.sync', $tour->slug), ['revision' => 'abc123'])
            ->assertOk();

        $this->actingAs($owner)
            ->delete(route('tours.offline.destroy', $tour->slug))
            ->assertOk();

        // Somebody else's bundle is not the signer's to throw away.
        $this->assertDatabaseCount('trip_offline_bundles', 1);
    }

    public function test_a_stranger_cannot_clear_somebody_elses_bundle(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $stranger = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('tours.offline.sync', $tour->slug), ['revision' => 'abc123'])
            ->assertOk();

        $this->actingAs($stranger)
            ->delete(route('tours.offline.destroy', $tour->slug))
            ->assertForbidden();

        $this->assertDatabaseCount('trip_offline_bundles', 1);
    }

    public function test_the_bundle_holds_the_itinerary_and_the_checklist(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        \App\Models\TourItineraryDay::factory()->create([
            'tour_plan_id' => $tour->id,
            'title' => 'Sreemangal tea gardens',
        ]);

        \App\Models\TourChecklistItem::factory()->create([
            'tour_plan_id' => $tour->id,
            'title' => 'Pack a raincoat',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('tours.offline.show', $tour->slug))
            ->assertOk();

        $this->assertCount(1, $response->json('itinerary'));
        $this->assertSame('Sreemangal tea gardens', $response->json('itinerary.0.title'));
        $this->assertCount(1, $response->json('checklist'));
        $this->assertSame('Pack a raincoat', $response->json('checklist.0.title'));
    }

    public function test_a_guest_cannot_ask_for_the_bundle(): void
    {
        $tour = $this->trip();

        $this->get(route('tours.offline.show', $tour->slug))
            ->assertRedirect(route('login'));
    }
}
