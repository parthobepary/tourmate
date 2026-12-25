<?php

namespace Tests\Feature;

use App\Actions\KeepImage;
use App\Actions\StoreTourCover;
use App\Models\TourPlan;
use App\Models\TripExpense;
use App\Models\User;
use App\Support\ImageUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageHostingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * What ImgBB sends back for an accepted upload.
     *
     * @return array<string, mixed>
     */
    private function imgbbResponse(string $url = 'https://i.ibb.co/abc123/photo.jpg'): array
    {
        return [
            'data' => [
                'id' => 'abc123',
                'url' => $url,
                'display_url' => $url,
                'delete_url' => 'https://ibb.co/abc123/somehash',
            ],
            'success' => true,
            'status' => 200,
        ];
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->image('beach.jpg', 1400, 900);
    }

    private function useImgbb(): void
    {
        config([
            'images.driver' => 'imgbb',
            'images.imgbb.key' => 'test-key',
            'images.imgbb.endpoint' => 'https://api.imgbb.com/1/upload',
        ]);
    }

    // -----------------------------------------------------------------
    // Reading an image back
    // -----------------------------------------------------------------

    public function test_a_stored_url_is_used_as_it_is(): void
    {
        $this->assertSame(
            'https://i.ibb.co/abc123/photo.jpg',
            ImageUrl::for('https://i.ibb.co/abc123/photo.jpg'),
        );
    }

    public function test_a_stored_path_still_goes_through_the_public_disk(): void
    {
        // The images uploaded before the host was turned on have to keep
        // working, side by side with the hosted ones.
        $url = ImageUrl::for('tour-covers/old.jpg');

        $this->assertNotNull($url);
        $this->assertStringContainsString('tour-covers/old.jpg', $url);
        $this->assertStringStartsNotWith('https://i.ibb.co', $url);
    }

    public function test_nothing_stored_is_no_url(): void
    {
        $this->assertNull(ImageUrl::for(null));
        $this->assertNull(ImageUrl::for(''));
    }

    // -----------------------------------------------------------------
    // Uploading
    // -----------------------------------------------------------------

    public function test_a_cover_is_uploaded_to_the_host_and_the_url_is_stored(): void
    {
        Storage::fake('public');
        $this->useImgbb();

        Http::fake([
            'api.imgbb.com/*' => Http::response($this->imgbbResponse()),
        ]);

        $stored = (new StoreTourCover)($this->image());

        $this->assertSame('https://i.ibb.co/abc123/photo.jpg', $stored);

        // Nothing was written locally: the point of the host is that the
        // app does not keep the file as well.
        $this->assertCount(0, Storage::disk('public')->allFiles());

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.imgbb.com')
            && $request->isMultipart());
    }

    public function test_the_key_is_sent_with_the_upload(): void
    {
        Storage::fake('public');
        $this->useImgbb();

        Http::fake(['api.imgbb.com/*' => Http::response($this->imgbbResponse())]);

        (new StoreTourCover)($this->image());

        Http::assertSent(function (Request $request): bool {
            $fields = collect($request->data())->keyBy('name');

            return ($fields['key']['contents'] ?? null) === 'test-key';
        });
    }

    public function test_the_local_disk_is_used_when_the_driver_is_local(): void
    {
        Storage::fake('public');

        config(['images.driver' => 'local']);

        Http::fake();

        $stored = (new StoreTourCover)($this->image());

        $this->assertStringStartsWith('tour-covers/', $stored);
        Storage::disk('public')->assertExists($stored);

        // The host is never called when it is not the driver.
        Http::assertNothingSent();
    }

    // -----------------------------------------------------------------
    // When the host is having a bad day
    // -----------------------------------------------------------------

    public function test_an_upload_falls_back_to_the_disk_when_the_host_refuses(): void
    {
        // Somebody saving a trip should not lose the form because an
        // image host was down. The picture lands locally instead.
        Storage::fake('public');
        $this->useImgbb();

        Http::fake(['api.imgbb.com/*' => Http::response('nope', 500)]);

        $stored = (new StoreTourCover)($this->image());

        $this->assertStringStartsWith('tour-covers/', $stored);
        Storage::disk('public')->assertExists($stored);
    }

    public function test_an_upload_falls_back_when_the_host_cannot_be_reached(): void
    {
        Storage::fake('public');
        $this->useImgbb();

        Http::fake(fn () => throw new ConnectionException('timed out'));

        $stored = (new StoreTourCover)($this->image());

        $this->assertStringStartsWith('tour-covers/', $stored);
        Storage::disk('public')->assertExists($stored);
    }

    public function test_an_upload_falls_back_when_the_host_returns_no_address(): void
    {
        Storage::fake('public');
        $this->useImgbb();

        Http::fake(['api.imgbb.com/*' => Http::response(['success' => true, 'data' => []])]);

        $stored = (new StoreTourCover)($this->image());

        $this->assertStringStartsWith('tour-covers/', $stored);
    }

    public function test_an_upload_stays_local_when_no_key_is_set(): void
    {
        // The driver can be switched on before the key is pasted in.
        // That should not break every upload in the app.
        Storage::fake('public');

        config(['images.driver' => 'imgbb', 'images.imgbb.key' => null]);

        Http::fake();

        $stored = (new StoreTourCover)($this->image());

        $this->assertStringStartsWith('tour-covers/', $stored);
        Http::assertNothingSent();
    }

    // -----------------------------------------------------------------
    // Deleting
    // -----------------------------------------------------------------

    public function test_deleting_a_hosted_image_leaves_the_local_disk_alone(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('tour-covers/keep-me.jpg', 'bytes');

        // A URL is not a path. Handing it to the local disk would at
        // best do nothing and at worst delete something else.
        (new KeepImage)->delete('https://i.ibb.co/abc123/photo.jpg');

        Storage::disk('public')->assertExists('tour-covers/keep-me.jpg');
    }

    public function test_deleting_a_local_image_removes_it(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('tour-covers/old.jpg', 'bytes');

        (new KeepImage)->delete('tour-covers/old.jpg');

        Storage::disk('public')->assertMissing('tour-covers/old.jpg');
    }

    // -----------------------------------------------------------------
    // What must never be sent to a public host
    // -----------------------------------------------------------------

    public function test_an_expense_receipt_is_never_sent_to_the_host(): void
    {
        // A receipt is somebody's money. An ImgBB link works for anybody
        // who has it, so receipts stay on the private disk however the
        // image driver is set.
        Storage::fake('private');
        $this->useImgbb();

        Http::fake(['api.imgbb.com/*' => Http::response($this->imgbbResponse())]);

        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->post("/tours/{$tour->slug}/expenses", [
            'title' => 'Hotel',
            'amount' => '1000',
            'category' => 'accommodation',
            'spent_on' => '2026-12-20',
            'participants' => [$owner->id],
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect();

        Http::assertNothingSent();

        $receipt = TripExpense::query()->firstOrFail()->receipt_path;

        $this->assertNotNull($receipt);
        $this->assertFalse(ImageUrl::isRemote($receipt));
        Storage::disk('private')->assertExists($receipt);
    }

    public function test_a_trip_document_is_never_sent_to_the_host(): void
    {
        // The same goes for the vault: tickets and booking
        // confirmations are not public pictures.
        Storage::fake('private');
        $this->useImgbb();

        Http::fake(['api.imgbb.com/*' => Http::response($this->imgbbResponse())]);

        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->post("/tours/{$tour->slug}/documents", [
            'title' => 'Bus ticket',
            'category' => 'ticket',
            'file' => UploadedFile::fake()->image('ticket.jpg'),
        ]);

        Http::assertNothingSent();
    }
}
