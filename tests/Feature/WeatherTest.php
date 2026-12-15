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
                'text' => json_encode(['forecasts' => array_map(
                    fn (int $day): array => ['date' => today()->addDays($day)->toDateString(), ...$forecast],
                    range(0, 6),
                )]),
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

    /**
     * Open the page, and then fetch the forecasts the way the browser
     * does: they are sent after the page, so it opens at once.
     */
    private function forecasts(?\Closure $check = null, string $url = '/weather?destination=Sreemangal'): void
    {
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Weather/Show')
                ->where('destination', 'Sreemangal')
                ->missing('forecasts')
                ->loadDeferredProps($check ?? fn ($reload) => $reload->has('forecasts')));
    }

    public function test_guests_can_see_the_weather_for_a_destination(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast())),
        ]);

        $this->forecasts(fn ($page) => $page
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

        $this->forecasts();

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

        $this->forecasts(fn ($page) => $page->has('forecasts', 0));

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

        $this->forecasts(fn ($page) => $page->has('forecasts', 0));

        $this->assertDatabaseCount('weather_reports', 0);
    }

    public function test_a_chance_of_rain_outside_the_scale_is_thrown_away(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer($this->providerForecast(
                rain: 140.0,
            ))),
        ]);

        $this->forecasts();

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

        $this->forecasts(fn ($page) => $page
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

        $this->forecasts();
        $this->forecasts();

        // The whole week is one question, and it is asked once.
        $this->assertCount(1, Http::recorded());
    }

    public function test_without_a_key_there_is_no_forecast_and_no_crash(): void
    {
        config()->set('services.anthropic.key', null);

        Http::preventStrayRequests();

        $this->forecasts(fn ($page) => $page->has('forecasts', 0));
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

        $this->actingAs($user)->forecasts(
            fn ($page) => $page->has('forecasts', 7),
            '/tours/'.$tour->slug.'/weather',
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

    public function test_days_gone_by_or_too_far_away_are_not_asked_about(): void
    {
        Http::fake();

        foreach ([today()->subMonth(), today()->addMonths(2)] as $date) {
            $this->forecasts(
                fn ($page) => $page->has('forecasts', 0),
                '/weather?destination=Sreemangal&date='.$date->toDateString(),
            );
        }

        Http::assertNothingSent();
    }

    public function test_one_visitor_cannot_keep_the_provider_busy(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($this->answer($this->providerForecast()))]);

        for ($n = 0; $n < 12; $n++) {
            $this->get('/weather?destination=Place'.$n)
                ->assertInertia(fn ($page) => $page->loadDeferredProps(fn ($reload) => $reload->has('forecasts')));
        }

        $this->assertCount(10, Http::recorded());
    }
}
