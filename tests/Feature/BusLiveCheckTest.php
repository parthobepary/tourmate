<?php

namespace Tests\Feature;

use App\Models\BusProvider;
use App\Models\BusService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BusLiveCheckTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The answer the model gives when the search finds something.
     *
     * @return array<string, mixed>
     */
    private function answer(): array
    {
        return [
            'content' => [[
                'type' => 'text',
                'text' => json_encode([
                    'services' => [[
                        'provider' => 'Green Line Paribahan',
                        'from' => 'Dhaka',
                        'to' => 'Chattogram',
                        'departure_time' => '08:00',
                        'duration_minutes' => 390,
                        'class' => 'ac',
                        'fare_min' => 900,
                        'fare_max' => 1400,
                        'source_url' => 'https://greenlinebd.com/dhaka-chattogram',
                    ]],
                    'explanation' => 'Two operators run this route overnight.',
                ]),
            ]],
        ];
    }

    public function test_guests_cannot_run_the_live_check(): void
    {
        $this->postJson('/buses/live-check')->assertUnauthorized();
    }

    public function test_the_live_check_returns_the_services_it_found(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer()),
        ]);

        $this->actingAs($user)
            ->postJson('/buses/live-check', ['from' => 'Dhaka', 'to' => 'Chattogram'])
            ->assertOk()
            ->assertJsonPath('services.0.provider', 'Green Line Paribahan')
            ->assertJsonPath('services.0.from', 'Dhaka')
            ->assertJsonPath('services.0.to', 'Chattogram')
            ->assertJsonPath('services.0.departure_time', '08:00')
            ->assertJsonPath('services.0.unverified', true)
            ->assertJsonPath('unverified', true);
    }

    public function test_every_live_service_is_marked_unverified(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer()),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/buses/live-check', ['from' => 'Dhaka'])
            ->assertOk();

        foreach ($response->json('services') as $service) {
            $this->assertTrue($service['unverified']);
        }
    }

    public function test_the_live_check_never_writes_to_the_catalogue(): void
    {
        $user = User::factory()->create();

        BusService::factory()->count(2)->create([
            'provider_id' => BusProvider::factory()->create()->id,
            'from_terminal' => 'Dhaka',
            'to_terminal' => 'Chattogram',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer()),
        ]);

        $this->actingAs($user)->postJson('/buses/live-check', ['from' => 'Dhaka'])->assertOk();

        // The catalogue is unchanged — the live check is only a hint.
        $this->assertDatabaseCount('bus_services', 2);
    }

    public function test_without_a_key_the_live_check_returns_nothing(): void
    {
        $user = User::factory()->create();

        config()->set('services.anthropic.key', null);

        Http::preventStrayRequests();

        $this->actingAs($user)
            ->postJson('/buses/live-check', ['from' => 'Dhaka'])
            ->assertOk()
            ->assertJsonPath('services', [])
            ->assertJsonPath('unverified', true);
    }

    public function test_an_api_error_returns_nothing_rather_than_breaking(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529),
        ]);

        $this->actingAs($user)
            ->postJson('/buses/live-check', ['from' => 'Dhaka'])
            ->assertOk()
            ->assertJsonPath('services', []);
    }

    public function test_a_row_without_the_essentials_is_dropped(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'services' => [
                            ['provider' => '', 'from' => 'Dhaka', 'to' => 'Chattogram'],
                            ['provider' => 'Shohoz', 'from' => 'Dhaka', 'to' => 'Chattogram'],
                        ],
                        'explanation' => null,
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/buses/live-check', ['from' => 'Dhaka'])
            ->assertOk();

        $this->assertCount(1, $response->json('services'));
        $this->assertSame('Shohoz', $response->json('services.0.provider'));
    }

    public function test_the_live_check_is_rate_limited(): void
    {
        $user = User::factory()->create();

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer()),
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)
                ->postJson('/buses/live-check', ['from' => 'Dhaka'])
                ->assertOk();
        }

        $this->actingAs($user)
            ->postJson('/buses/live-check', ['from' => 'Dhaka'])
            ->assertStatus(429);
    }
}
