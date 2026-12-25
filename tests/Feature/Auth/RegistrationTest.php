<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '+880 1712-345678',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('posts.index', absolute: false));

        // Stored in one form, however it was typed.
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'phone' => '01712345678',
        ]);
    }

    public function test_a_missing_wrong_or_taken_phone_is_refused(): void
    {
        User::factory()->create(['phone' => '01712345678']);

        foreach ([null, '12345', '01112345678', '+8801712', '8801712345678', ['x']] as $phone) {
            $this->post('/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => $phone,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])->assertSessionHasErrors('phone');
        }

        $this->assertGuest();
    }
}
