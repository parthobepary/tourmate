<?php

namespace Tests\Feature\Auth;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('posts.index', absolute: false));
    }

    public function test_users_can_log_in_with_their_phone(): void
    {
        $user = User::factory()->create(['phone' => '01712345678']);

        foreach (['01712345678', '+880 1712-345678'] as $phone) {
            $this->post('/login', ['email' => $phone, 'password' => 'password']);

            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }

        $this->post('/login', ['email' => '01712345678', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_phone_on_two_accounts_logs_nobody_in(): void
    {
        User::factory()->count(2)->create(['phone' => '01712345678']);

        $this->post('/login', ['email' => '01712345678', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_profile_cannot_take_somebody_elses_phone(): void
    {
        User::factory()->create(['phone' => '01712345678']);
        $user = User::factory()->create(['phone' => '01812345678']);

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '+8801712345678',
        ])->assertSessionHasErrors('phone');

        $this->assertSame('01812345678', $user->refresh()->phone);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_somebody_already_signed_in_is_sent_to_the_feed(): void
    {
        // Laravel's own default for this looks for a route named
        // "dashboard" and finds one, so without an override the three
        // ways in disagree: signing in goes to the feed, but opening
        // /login while already signed in goes somewhere else.
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect(route('posts.index'));
        $this->actingAs($user)->get('/register')->assertRedirect(route('posts.index'));
    }

    public function test_signing_in_still_honours_where_somebody_was_going(): void
    {
        // The feed is only the fallback. Somebody who followed a link to
        // a trip's expenses and was asked to sign in should land on the
        // expenses, not be dumped on the feed having lost their place.
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $this->get("/tours/{$tour->slug}/expenses")->assertRedirect('/login');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect("/tours/{$tour->slug}/expenses");
    }
}
