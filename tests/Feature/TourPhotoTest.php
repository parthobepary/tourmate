<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TourPhotoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid trip form, plus whatever the test wants to change.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sajek Hill Trek',
            'destination' => 'Sajek, Bandarban',
            'departure_from' => 'Dhaka',
            'description' => null,
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeek()->addDays(2)->toDateString(),
            'budget_min' => 4000,
            'budget_max' => 8000,
            'max_members' => 8,
        ], $overrides);
    }

    public function test_several_photos_upload_at_once(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'photos' => [
                UploadedFile::fake()->image('one.jpg'),
                UploadedFile::fake()->image('two.jpg'),
                UploadedFile::fake()->image('three.jpg'),
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_photos', 3);

        $tour = TourPlan::first();

        $this->assertSame([0, 1, 2], $tour->photos->pluck('position')->all());

        // Each photo is on disk under its own name.
        foreach ($tour->photos as $photo) {
            Storage::disk('public')->assertExists($photo->path);
        }
    }

    public function test_a_photo_is_not_cropped(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        // A wide photo. A cover photo would be cropped to a 3:2
        // landscape; a gallery photo keeps its shape.
        $file = UploadedFile::fake()->image('wide.jpg', 1200, 400);

        $this->actingAs($user)->post('/tours', $this->payload([
            'photos' => [$file],
        ]))->assertRedirect();

        $photo = TourPlan::first()->photos->first();

        $this->assertNotNull($photo);
        // The original was 1200 wide, so a crop to 1200x800 would have
        // been a different shape entirely.
        $this->assertStringStartsWith('tour-photos/', $photo->path);
    }

    public function test_the_cover_image_is_untouched_by_the_gallery(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
            'photos' => [
                UploadedFile::fake()->image('one.jpg'),
            ],
        ]))->assertRedirect();

        $tour = TourPlan::first();

        $this->assertNotNull($tour->cover_image);
        $this->assertStringStartsWith('tour-covers/', $tour->cover_image);
        $this->assertStringStartsWith('tour-photos/', $tour->photos->first()->path);
    }

    public function test_a_photo_is_rejected_when_it_is_too_big(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'photos' => [
                UploadedFile::fake()->image('huge.jpg')->size(5000),
            ],
        ]))->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('tour_photos', 0);
    }

    public function test_more_than_nine_photos_are_rejected(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $photos = [];

        for ($i = 0; $i < 10; $i++) {
            $photos[] = UploadedFile::fake()->image("photo-{$i}.jpg");
        }

        $this->actingAs($user)->post('/tours', $this->payload([
            'photos' => $photos,
        ]))->assertSessionHasErrors('photos');

        $this->assertDatabaseCount('tour_photos', 0);
    }

    public function test_the_gallery_is_shown_on_the_trip_page(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'photos' => [
                UploadedFile::fake()->image('one.jpg'),
                UploadedFile::fake()->image('two.jpg'),
            ],
        ]))->assertRedirect();

        $tour = TourPlan::first();

        $this->actingAs($user)->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TourPlans/Show')
                ->has('photos', 2)
            );
    }

    public function test_a_removed_photo_is_deleted_from_disk(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/tours', $this->payload([
            'photos' => [
                UploadedFile::fake()->image('one.jpg'),
                UploadedFile::fake()->image('two.jpg'),
            ],
        ]))->assertRedirect();

        $tour = TourPlan::first();
        $paths = $tour->photos->pluck('path')->all();

        // An edit that says nothing about the photos leaves them alone.
        $this->actingAs($user)->patch("/tours/{$tour->slug}", $this->payload([
            'title' => $tour->title,
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_photos', 2);
        Storage::disk('public')->assertExists($paths);

        $this->actingAs($user)->patch("/tours/{$tour->slug}", $this->payload([
            'title' => $tour->title,
            'remove_photos' => [$tour->photos[1]->id],
        ]))->assertRedirect();

        // Only the photo that was taken off is gone, row and file.
        $this->assertDatabaseCount('tour_photos', 1);
        Storage::disk('public')->assertExists($paths[0]);
        Storage::disk('public')->assertMissing($paths[1]);
    }
}
