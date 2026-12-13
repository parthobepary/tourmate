<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_fields_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'bio' => 'Weekend traveller, mostly hill tracks.',
                'phone' => '01712345678',
                'gender' => 'male',
                'city' => 'Dhaka',
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Weekend traveller, mostly hill tracks.', $user->bio);
        $this->assertSame('01712345678', $user->phone);
        $this->assertSame('male', $user->gender);
        $this->assertSame('Dhaka', $user->city);
    }

    public function test_gender_must_be_one_of_the_allowed_values(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'gender' => 'spaceship',
            ]);

        $response->assertSessionHasErrors('gender');
    }

    public function test_avatar_is_stored_and_resized_to_a_square(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post('/profile', [
                '_method' => 'patch',
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->image('me.jpg', 900, 600),
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        $user->refresh();

        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);

        [$width, $height] = getimagesizefromstring(
            Storage::disk('public')->get($user->avatar)
        );

        $this->assertSame(400, $width);
        $this->assertSame(400, $height);
    }

    public function test_uploading_a_new_avatar_deletes_the_old_one(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile', [
            '_method' => 'patch',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('first.jpg', 500, 500),
        ]);

        $first = $user->refresh()->avatar;

        $this->actingAs($user)->post('/profile', [
            '_method' => 'patch',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('second.jpg', 500, 500),
        ]);

        $second = $user->refresh()->avatar;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_avatar_can_be_removed(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile', [
            '_method' => 'patch',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('me.jpg', 500, 500),
        ]);

        $path = $user->refresh()->avatar;

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'remove_avatar' => true,
        ]);

        $this->assertNull($user->refresh()->avatar);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_oversized_avatar_is_rejected(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/profile', [
            '_method' => 'patch',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('huge.jpg')->size(3000),
        ]);

        $response->assertSessionHasErrors('avatar');
        $this->assertNull($user->refresh()->avatar);
    }

    public function test_deleting_an_account_removes_its_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile', [
            '_method' => 'patch',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('me.jpg', 500, 500),
        ]);

        $path = $user->refresh()->avatar;

        $this->actingAs($user)->delete('/profile', ['password' => 'password']);

        Storage::disk('public')->assertMissing($path);
    }

    public function test_public_profile_is_visible_to_guests(): void
    {
        $user = User::factory()->create([
            'name' => 'Nabila Rahman',
            'city' => 'Chattogram',
        ]);

        $this->get("/profile/{$user->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Profile/Show')
                ->where('profile.name', 'Nabila Rahman')
                ->where('profile.city', 'Chattogram')
                ->where('profile.is_own_profile', false)
            );
    }

    public function test_public_profile_does_not_leak_private_contact_details(): void
    {
        $user = User::factory()->create([
            'email' => 'nabila@tourmate.test',
            'phone' => '01712345678',
        ]);

        $response = $this->get("/profile/{$user->id}");

        $response->assertDontSee('nabila@tourmate.test');
        $response->assertDontSee('01712345678');
    }

    public function test_own_public_profile_is_flagged_as_such(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get("/profile/{$user->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('profile.is_own_profile', true));
    }

    public function test_initials_fall_back_when_there_is_no_avatar(): void
    {
        $user = User::factory()->create(['name' => 'Rafi Ahmed', 'avatar' => null]);

        $this->assertSame('RA', $user->initials);
        $this->assertNull($user->avatar_url);
    }

    public function test_the_public_profile_lists_the_users_open_trips(): void
    {
        $user = User::factory()->create();

        $open = TourPlan::factory()->create([
            'user_id' => $user->id,
            'title' => 'Sajek Hill Trek',
        ]);

        // A closed trip and someone else's trip must not show up here.
        TourPlan::factory()->closed()->create([
            'user_id' => $user->id,
            'title' => 'Closed trip',
        ]);

        TourPlan::factory()->create(['title' => 'Someone else\'s trip']);

        $this->get("/profile/{$user->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('trips', 1)
                ->where('trips.0.id', $open->id)
                ->where('trips.0.title', 'Sajek Hill Trek')
            );
    }

    public function test_the_public_profile_lists_no_trips_for_a_new_user(): void
    {
        $user = User::factory()->create();

        $this->get("/profile/{$user->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('trips', 0));
    }
}
