<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Inertia;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_trip_shows_the_app_error_page(): void
    {
        $response = $this->get('/tours/no-such-trip');

        $response->assertNotFound();
        $response->assertSee('That page is not here');
        $response->assertSee('Browse trips');
    }

    public function test_a_missing_profile_shows_the_app_error_page(): void
    {
        $response = $this->get('/profile/99999');

        $response->assertNotFound();
        $response->assertSee('That page is not here');
    }

    public function test_a_missing_chat_room_shows_the_app_error_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/chat/99999');

        $response->assertNotFound();
        $response->assertSee('That page is not here');
    }

    public function test_a_missing_applicant_list_shows_the_app_error_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/tours/99999/interests');

        $response->assertNotFound();
        $response->assertSee('That page is not here');
    }

    public function test_an_inertia_request_gets_the_inertia_error_page(): void
    {
        $response = $this->get('/tours/no-such-trip', [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
        ]);

        $response->assertNotFound();

        // An error is returned as raw JSON rather than a page view, so the
        // body is checked directly.
        $response->assertJsonPath('component', 'Error');
        $response->assertJsonPath('props.status', 404);
    }

    public function test_the_standalone_error_page_is_styled_like_the_rest_of_the_app(): void
    {
        $html = $this->get('/tours/no-such-trip')->getContent();

        // The page renders outside the Inertia app, so it has to bring
        // its own stylesheet. Without one it falls back to the browser's
        // default serif text and blue links.
        $this->assertStringContainsString(
            'resources/css/app.css',
            $html,
            'The standalone error page must link the stylesheet.',
        );

        $this->assertStringContainsString('bg-surface-page', $html);
        $this->assertStringContainsString('btn-primary', $html);

        // The old grey palette must be gone.
        $this->assertStringNotContainsString('gray-', $html);
    }

    public function test_a_guest_is_sent_to_the_login_page_rather_than_an_error(): void
    {
        $this->get('/tours/create')->assertRedirect('/login');
    }

    public function test_a_failed_form_comes_back_with_its_mistakes_attached(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tours', [
                'title' => 'Trip',
                'destination' => 'Somewhere',
                'start_date' => now()->addWeek()->toDateString(),
                'end_date' => now()->addWeek()->subDay()->toDateString(),
                'max_members' => 6,
            ])
            ->assertSessionHasErrors('end_date');
    }
}
