<?php

namespace Tests\Feature;

use App\Models\BusProvider;
use App\Models\BusService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BusAiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The answer the model gives when everything goes well.
     *
     * @return array<string, mixed>
     */
    private function answer(array $rankedIds, string $explanation = 'The earlier one is cheaper and quicker.'): array
    {
        return [
            'content' => [[
                'type' => 'text',
                'text' => json_encode([
                    'ranked_ids' => $rankedIds,
                    'explanation' => $explanation,
                ]),
            ]],
        ];
    }

    private function service(string $to = 'Chattogram'): BusService
    {
        return BusService::factory()->create([
            'provider_id' => BusProvider::factory()->create()->id,
            'from_terminal' => 'Dhaka',
            'to_terminal' => $to,
            'departure_time' => '08:00:00',
        ]);
    }

    public function test_guests_cannot_ask_the_model(): void
    {
        $this->postJson('/buses/suggest')->assertUnauthorized();
    }

    public function test_the_model_ranks_the_services_it_was_given(): void
    {
        $user = User::factory()->create();
        $first = $this->service('Chattogram');
        $second = $this->service('Sylhet');

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([$second->id, $first->id])),
        ]);

        $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertOk()
            ->assertJsonPath('ranked_ids', [$second->id, $first->id])
            ->assertJsonPath('explanation', 'The earlier one is cheaper and quicker.');
    }

    public function test_a_hallucinated_id_is_dropped(): void
    {
        $user = User::factory()->create();
        $real = $this->service();

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([999999, $real->id])),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertOk();

        // The invented id is gone. The real one is still there.
        $this->assertSame([$real->id], $response->json('ranked_ids'));
        $this->assertNotContains(999999, $response->json('ranked_ids'));
    }

    public function test_a_service_the_model_left_out_keeps_its_place(): void
    {
        $user = User::factory()->create();
        $first = $this->service('Chattogram');
        $second = $this->service('Sylhet');
        $third = $this->service('Khulna');

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([$third->id])),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertOk();

        $this->assertSame([$third->id, $first->id, $second->id], $response->json('ranked_ids'));
    }

    public function test_without_a_key_the_model_is_never_called(): void
    {
        $user = User::factory()->create();
        $this->service();

        config()->set('services.anthropic.key', null);

        // No stray request may leave the app.
        Http::preventStrayRequests();

        $response = $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertOk();

        $this->assertNotEmpty($response->json('ranked_ids'));
        $this->assertNull($response->json('explanation'));
    }

    public function test_an_api_error_still_returns_the_plain_results(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        Http::fake([
            'api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertOk();

        $this->assertSame([$service->id], $response->json('ranked_ids'));
        $this->assertNull($response->json('explanation'));
    }

    public function test_a_network_failure_still_returns_the_plain_results(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        Http::fake([
            'api.anthropic.com/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('boom'),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertOk();

        $this->assertSame([$service->id], $response->json('ranked_ids'));
    }

    public function test_a_nonsense_answer_still_returns_the_plain_results(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        Http::fake([
            'api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'not json at all']]]),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertOk();

        $this->assertSame([$service->id], $response->json('ranked_ids'));
        $this->assertNull($response->json('explanation'));
    }

    public function test_the_page_loads_without_a_key(): void
    {
        config()->set('services.anthropic.key', null);

        BusService::factory()->count(2)->create();

        Http::preventStrayRequests();

        $this->get('/buses')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('BusServices/Index')
                ->where('aiEnabled', false)
            );
    }

    public function test_the_page_shows_the_panel_when_a_key_is_set(): void
    {
        config()->set('services.anthropic.key', 'test-key');

        BusService::factory()->count(2)->create();

        $this->get('/buses')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('aiEnabled', true));
    }

    public function test_the_page_load_does_not_call_the_model(): void
    {
        config()->set('services.anthropic.key', 'test-key');

        BusService::factory()->count(2)->create();

        // A page load must not spend a call.
        Http::preventStrayRequests();

        $this->get('/buses')->assertOk();
    }

    public function test_the_search_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $this->service();

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([])),
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)
                ->postJson('/buses/suggest', ['from' => 'Dhaka'])
                ->assertOk();
        }

        // The eleventh call is refused.
        $this->actingAs($user)
            ->postJson('/buses/suggest', ['from' => 'Dhaka'])
            ->assertStatus(429);
    }
}
