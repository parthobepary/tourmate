<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\WeatherReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The weather for a place.
 *
 * The rule this file exists to pin down: **a forecast is only ever
 * written from a provider's own answer.** There is no such thing as a
 * generated forecast, so the tests below cover the day the provider
 * cannot answer as carefully as the day it can.
 */
class WeatherTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The answer the model gives when everything goes well.
     *
     * @param  array<string, mixed>  $forecast
     * @return array<string, mixed>
     */
    private function answer(array $forecast): array
    {
        return [
            'content' => [[
                'type' => 'text',
                'text' => json_encode(['forecast' => $forecast]),
            ]],
        ];
    }

    /**
     * One forecast, as a provider would answer for it.
     *
     * @return array<string, mixed>
     */
    private function providerForecast(
        ?float $high = 28.5,
        ?float $low = 19.0,
        ?float $rain = 40.0,
        string $condition = 'Light rain',
    ): array {
        return [
            'high_c' => $high,
            'low_c' => $low,
            'rain_chance' => $rain,
            'condition' => $condition,
            'summary' => 'Warm and humid with showers in the afternoon.',
            'source_url' => 'https://example.com/forecast',
        ];
    }

    public function test_guests_can_see_the_weather_for_a_destination(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast())),
        ]);

        $this->get('/weather?destination=Sreemangal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Weather/Show')
                ->where('destination', 'Sreemangal')
                ->has('forecasts', 7)
                ->where('forecasts.0.high_c', 28.5)
                ->where('forecasts.0.condition', 'Light rain')
                ->where('forecasts.0.provider', 'Anthropic web search')
                ->where('forecasts.0.day_label', 'Today')
            );
    }

    public function test_a_forecast_is_saved_with_where_it_came_from(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast())),
        ]);

        $this->get('/weather?destination=Sreemangal')->assertOk();

        $this->assertDatabaseHas('weather_reports', [
            'destination' => 'Sreemangal',
            'high_c' => 28.5,
            'provider' => 'Anthropic web search',
            'source_url' => 'https://example.com/forecast',
        ]);

        $report = WeatherReport::query()->firstOrFail();

        // The forecast says when it was checked and when it goes stale.
        $this->assertNotNull($report->fetched_at);
        $this->assertNotNull($report->expires_at);
        $this->assertTrue($report->isFresh());
    }

    public function test_a_forecast_without_a_temperature_is_not_a_forecast(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast(
                high: null,
                condition: 'Clear',
            ))),
        ]);

        $this->get('/weather?destination=Sreemangal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('forecasts', 0));

        $this->assertDatabaseCount('weather_reports', 0);
    }

    public function test_a_forecast_that_says_nothing_is_not_shown(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([
                'high_c' => 28.5,
                'low_c' => 19.0,
                'rain_chance' => null,
                'condition' => null,
                'summary' => null,
                'source_url' => null,
            ])),
        ]);

        $this->get('/weather?destination=Sreemangal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('forecasts', 0));

        $this->assertDatabaseCount('weather_reports', 0);
    }

    public function test_a_chance_of_rain_outside_the_scale_is_thrown_away(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast(
                rain: 140.0,
            ))),
        ]);

        $this->get('/weather?destination=Sreemangal')->assertOk();

        $report = WeatherReport::query()->firstOrFail();

        $this->assertNull($report->rain_chance);
    }

    public function test_a_stale_forecast_is_shown_with_its_age(): void
    {
        $report = WeatherReport::query()->create([
            'destination' => 'Sreemangal',
            'for_date' => today(),
            'high_c' => 28.5,
            'low_c' => 19.0,
            'rain_chance' => 40.0,
            'condition' => 'Light rain',
            'summary' => 'Warm and humid.',
            'provider' => 'Anthropic web search',
            'source_url' => 'https://example.com/forecast',
            // Checked yesterday — too old to pass off as current.
            'fetched_at' => now()->subDay(),
            'expires_at' => now()->subHours(18),
        ]);

        $this->assertTrue($report->isStale());

        // The provider is not even asked, because we already have one.
        Http::preventStrayRequests();

        $this->get('/weather?destination=Sreemangal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('forecasts', 1)
                ->where('forecasts.0.is_fresh', false)
                ->where('forecasts.0.freshness', 'Checked yesterday')
            );
    }

    public function test_the_same_forecast_is_not_looked_up_twice(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast())),
        ]);

        $this->get('/weather?destination=Sreemangal')->assertOk();
        $this->get('/weather?destination=Sreemangal')->assertOk();

        // Once for today, and once for tomorrow — the run is seven days.
        $this->assertLessThanOrEqual(7, Http::recorded()->count());
    }

    public function test_without_a_key_there_is_no_forecast_and_no_crash(): void
    {
        config()->set('services.anthropic.key', null);

        Http::preventStrayRequests();

        $this->get('/weather?destination=Sreemangal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('forecasts', 0)
                ->has('limitations.notes')
            );
    }

    public function test_the_page_says_what_the_forecast_cannot_do(): void
    {
        Http::preventStrayRequests();

        $this->get('/weather?destination=Sreemangal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('limitations.max_days_ahead', WeatherReport::MAX_DAYS_AHEAD)
                ->where('limitations.fresh_hours', WeatherReport::FRESH_HOURS)
                ->has('limitations.notes', 3)
            );
    }

    public function test_a_trip_can_ask_for_its_own_weather(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $user->id,
            'destination' => 'Sreemangal',
            'start_date' => today(),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast())),
        ]);

        $this->actingAs($user)
            ->get('/tours/'.$tour->slug.'/weather')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Weather/Show')
                ->where('destination', 'Sreemangal')
                ->has('forecasts', 7)
            );
    }

    public function test_a_trip_nobody_may_see_has_no_weather(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'destination' => 'Sreemangal',
            // A listed trip is not on the public list, so a stranger
            // cannot reach it at all.
            'visibility' => TourPlan::VISIBILITY_LISTED,
        ]);

        Http::preventStrayRequests();

        // A trip the reader may not find is a 404, not a 403.
        $this->actingAs($other)
            ->get('/tours/'.$tour->slug.'/weather')
            ->assertNotFound();
    }
}
