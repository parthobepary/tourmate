<?php

namespace App\Actions;

use App\Models\WeatherReport;
use App\Support\WeatherProvider;
use Carbon\CarbonImmutable;

/**
 * The weather for a destination and a date.
 *
 * The forecast is only ever written from a provider's own answer. When
 * the provider cannot answer, the caller gets whatever we already had —
 * with its age showing — or nothing at all. There is no such thing as a
 * generated forecast.
 */
class FindWeather
{
    public function __construct(
        private readonly WeatherProvider $provider,
    ) {}

    /**
     * The forecasts for a run of days, starting on a date.
     *
     * A day the provider cannot answer for is simply missing from the
     * list — it is never filled in with a guess. A day that has passed,
     * or one too far away to have a forecast, is not asked about.
     *
     * @return list<WeatherReport>
     */
    public function handleRange(string $destination, CarbonImmutable|string $start, int $days = 7, ?string $asker = null): array
    {
        $start = ($start instanceof CarbonImmutable ? $start : CarbonImmutable::parse($start))->startOfDay();

        $today = CarbonImmutable::today();
        $last = $today->addDays(WeatherReport::MAX_DAYS_AHEAD);
        $dates = [];

        for ($offset = 0; $offset < max(1, min($days, WeatherReport::MAX_DAYS_AHEAD)); $offset++) {
            $date = $start->addDays($offset);

            if ($date->betweenIncluded($today, $last)) {
                $dates[] = $date->toDateString();
            }
        }

        return $this->provider->forecasts($destination, $dates, $asker);
    }
}
