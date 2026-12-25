<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
        //
        // Vite writes the source path while the dev server is running and
        // a hashed build asset once it is not. Both are a linked
        // stylesheet, so either passes. Pinning the dev path alone made
        // this fail whenever the app was served from a build — which is
        // how it is served in production, the one place an error page
        // really has to look right.
        $this->assertMatchesRegularExpression(
            '~<link[^>]+href="[^"]*(?:resources/css/app\.css|build/assets/[^"]+\.css)"~',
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

    public function test_a_wrong_method_shows_the_app_error_page(): void
    {
        $user = User::factory()->create();

        // The poll route only answers to PATCH, so a GET is a 405.
        $response = $this->actingAs($user)->get('/chat/99999/polls/1');

        $response->assertStatus(405);
        $response->assertSee('That is not something you can do here');
    }

    public function test_an_error_page_never_shows_a_raw_exception_name(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/chat/99999/polls/1');

        // Laravel's own page shows the exception class and the route it
        // failed on. Neither means anything to the reader.
        $response->assertDontSee('MethodNotAllowedHttpException');
        $response->assertDontSee('Symfony\Component');
        $response->assertDontSee('supported methods');
    }

    public function test_an_error_json_response_carries_no_stack_trace(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/chat/99999/polls/1');

        $response->assertStatus(405);
        $response->assertJsonPath('status', 405);

        // Laravel's JSON handler answers with the exception, the file and
        // the whole trace.
        $body = $response->getContent();

        $this->assertStringNotContainsString('MethodNotAllowedHttpException', $body);
        $this->assertStringNotContainsString('trace', $body);
        $this->assertStringNotContainsString('vendor/laravel', $body);
    }

    public function test_a_rate_limited_request_keeps_its_own_response(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.anthropic.com/*' => Http::response('ok'),
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)
                ->postJson('/buses/live-check', ['from' => 'Dhaka'])
                ->assertOk();
        }

        // The limiter builds its own 429, with its own body and its own
        // Retry-After header. The error handler must let it through
        // rather than replacing it with a generic 500.
        $response = $this->actingAs($user)
            ->postJson('/buses/live-check', ['from' => 'Dhaka']);

        $response->assertStatus(429);
        $response->assertJsonPath('error', 'You are searching too often. Try again later.');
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
