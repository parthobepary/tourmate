<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\TripDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * A trip's private document vault.
 *
 * The rules this file exists to pin down:
 *
 * - **The file has no public address.** It is on the private disk and
 *   is only ever served through a route that checks who is asking.
 * - **Only the people entitled to a document may open it** — the
 *   uploader, the trip's people, and the people explicitly named.
 * - **The authorisation is re-checked on every download.** A link that
 *   worked once does not keep working.
 * - **Only the uploader may remove or share a document.**
 * - **A sensitive document is never cached offline.**
 */
class TripDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function trip(?User $owner = null): TourPlan
    {
        return TourPlan::factory()->create([
            'user_id' => ($owner ?? User::factory()->create())->id,
        ]);
    }

    /**
     * A traveller whose application to the trip was accepted, so they
     * are one of the people on it.
     */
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

    public function test_the_vault_is_open_to_the_people_on_the_trip(): void
    {
        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $traveller = $this->member($tour);

        $this->actingAs($traveller)
            ->get(route('tours.documents.index', $tour->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TripDocuments/Index')
            );
    }

    public function test_a_stranger_cannot_reach_the_vault(): void
    {
        $tour = $this->trip();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get(route('tours.documents.index', $tour->slug))
            ->assertForbidden();
    }

    public function test_a_guest_cannot_reach_the_vault(): void
    {
        $tour = $this->trip();

        $this->get(route('tours.documents.index', $tour->slug))
            ->assertRedirect(route('login'));
    }

    public function test_a_document_is_stored_on_the_private_disk(): void
    {
        Storage::fake('private');
        Storage::fake('public');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'Bus ticket to Sreemangal',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 120, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $this->assertSame('trip-documents/'.basename($document->path), $document->path);
        $this->assertTrue(Storage::disk('private')->exists($document->path));

        // **The public disk is never written to.** A file on the public
        // disk has an address anybody can guess.
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_the_original_name_is_only_a_label(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('../../escape.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        // The name on disk is generated, so a name with a path
        // separator in it cannot escape the disk.
        $this->assertStringStartsWith('trip-documents/', $document->path);
        $this->assertStringNotContainsString('..', $document->path);
    }

    public function test_a_file_that_is_not_a_photo_or_a_pdf_is_refused(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A script',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('payload.exe', 20, 'application/octet-stream'),
            ],
        )->assertSessionHasErrors('file');

        $this->assertDatabaseCount('trip_documents', 0);
    }

    public function test_an_oversized_file_is_refused(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A huge scan',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('huge.pdf', 11 * 1024, 'application/pdf'),
            ],
        )->assertSessionHasErrors('file');

        $this->assertDatabaseCount('trip_documents', 0);
    }

    public function test_the_document_list_carries_no_path(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $this->actingAs($owner)
            ->get(route('tours.documents.index', $tour->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TripDocuments/Index')
                ->has('documents', 1)
                // There is no address to leak.
                ->missing('documents.0.path')
                ->missing('documents.0.url')
            );
    }

    public function test_a_person_on_the_trip_can_download_a_document(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $traveller = $this->member($tour);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $this->actingAs($traveller)
            ->get(route('tours.documents.download', [$tour->slug, $document->id]))
            ->assertOk();
    }

    public function test_a_stranger_cannot_download_a_document(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $stranger = User::factory()->create();

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A passport',
                'category' => TripDocument::CATEGORY_IDENTITY,
                'file' => UploadedFile::fake()->create('passport.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        // **The file is on the private disk and the download route
        // checks who is asking.**
        $this->actingAs($stranger)
            ->get(route('tours.documents.download', [$tour->slug, $document->id]))
            ->assertForbidden();
    }

    public function test_a_document_of_another_trip_is_a_404(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $otherTour = $this->trip();

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        // A document addressed through the wrong trip does not exist on
        // that page.
        $this->actingAs($owner)
            ->get(route('tours.documents.download', [$otherTour->slug, $document->id]))
            ->assertNotFound();
    }

    public function test_only_the_uploader_may_remove_a_document(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $traveller = $this->member($tour);

        $this->actingAs($traveller)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'My ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        // The owner may read it but may not take it away from the
        // person who put it there.
        $this->actingAs($owner)
            ->delete(route('tours.documents.destroy', [$tour->slug, $document->id]))
            ->assertForbidden();

        $this->assertDatabaseCount('trip_documents', 1);
    }

    public function test_the_uploader_may_remove_a_document_and_the_file_goes(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $path = $document->path;

        $this->actingAs($owner)
            ->delete(route('tours.documents.destroy', [$tour->slug, $document->id]))
            ->assertRedirect();

        $this->assertDatabaseCount('trip_documents', 0);

        // The file is removed with the row.
        Storage::disk('private')->assertMissing($path);
    }

    public function test_a_document_may_be_shared_with_somebody_on_the_trip(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $traveller = $this->member($tour);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $this->actingAs($owner)->post(
            route('tours.documents.share', [$tour->slug, $document->id]),
            ['user_ids' => [$traveller->id]],
        )->assertRedirect();

        $this->assertDatabaseHas('trip_document_access', [
            'trip_document_id' => $document->id,
            'user_id' => $traveller->id,
            'granted_by' => $owner->id,
        ]);
    }

    public function test_a_strangers_id_cannot_be_smuggled_into_a_grant(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $stranger = User::factory()->create();

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A passport',
                'category' => TripDocument::CATEGORY_IDENTITY,
                'file' => UploadedFile::fake()->create('passport.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $this->actingAs($owner)->post(
            route('tours.documents.share', [$tour->slug, $document->id]),
            ['user_ids' => [$stranger->id]],
        )->assertRedirect();

        // The browser can send any id. The server keeps only the people
        // who are genuinely on the trip.
        $this->assertDatabaseCount('trip_document_access', 0);
    }

    public function test_a_grant_can_be_taken_back(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);
        $traveller = $this->member($tour);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $this->actingAs($owner)->post(
            route('tours.documents.share', [$tour->slug, $document->id]),
            ['user_ids' => [$traveller->id]],
        )->assertRedirect();

        $this->actingAs($owner)
            ->delete(route('tours.documents.unshare', [$tour->slug, $document->id, $traveller->id]))
            ->assertRedirect();

        $this->assertDatabaseCount('trip_document_access', 0);
    }

    public function test_an_identity_document_is_marked_sensitive(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'My passport',
                'category' => TripDocument::CATEGORY_IDENTITY,
                'file' => UploadedFile::fake()->create('passport.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $this->assertTrue($document->is_sensitive);
    }

    public function test_an_identity_document_cannot_be_asked_to_be_cached_offline(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'My passport',
                'category' => TripDocument::CATEGORY_IDENTITY,
                // The browser asks for it. The server does not agree.
                'is_offline_enabled' => '1',
                'file' => UploadedFile::fake()->create('passport.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        // **A passport is never put on a device by the app.**
        $this->assertFalse($document->is_offline_enabled);
    }

    public function test_a_ticket_may_be_asked_to_be_cached_offline(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $this->actingAs($owner)->post(
            route('tours.documents.store', $tour->slug),
            [
                'title' => 'A ticket',
                'category' => TripDocument::CATEGORY_TICKET,
                'is_offline_enabled' => '1',
                'file' => UploadedFile::fake()->create('ticket.pdf', 20, 'application/pdf'),
            ],
        )->assertRedirect();

        $document = TripDocument::query()->firstOrFail();

        $this->assertFalse($document->is_sensitive);
        $this->assertTrue($document->is_offline_enabled);
    }

    public function test_the_model_knows_which_categories_are_sensitive(): void
    {
        $this->assertContains(TripDocument::CATEGORY_IDENTITY, TripDocument::SENSITIVE_CATEGORIES);
        $this->assertNotContains(TripDocument::CATEGORY_TICKET, TripDocument::SENSITIVE_CATEGORIES);
        $this->assertNotContains(TripDocument::CATEGORY_BOOKING, TripDocument::SENSITIVE_CATEGORIES);
    }

    public function test_a_row_whose_file_is_gone_does_not_download(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->trip($owner);

        $document = TripDocument::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
        ]);

        // The file is not on the disk, so there is nothing to serve.
        $this->actingAs($owner)
            ->get(route('tours.documents.download', [$tour->slug, $document->id]))
            ->assertNotFound();
    }
}
