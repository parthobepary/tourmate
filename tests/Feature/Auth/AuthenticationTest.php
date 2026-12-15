<?php

namespace Tests\Feature\Auth;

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
        $response->assertRedirect(route('dashboard', absolute: false));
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
}
