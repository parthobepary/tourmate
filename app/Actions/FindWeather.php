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
     * The forecast for a destination on a date.
     *
     * @return WeatherReport|null
     */
    public function handle(string $destination, CarbonImmutable|string $date): ?WeatherReport
    {
        $destination = trim($destination);

        if ($destination === '') {
            return null;
        }

        return $this->provider->forecast($destination, $date);
    }

    /**
     * The forecasts for a run of days, starting on a date.
     *
     * A day the provider cannot answer for is simply missing from the
     * list — it is never filled in with a guess.
     *
     * @return list<WeatherReport>
     */
    public function handleRange(string $destination, CarbonImmutable|string $start, int $days = 7): array
    {
        $start = $start instanceof CarbonImmutable
            ? $start->startOfDay()
            : CarbonImmutable::parse($start)->startOfDay();

        $days = max(1, min($days, WeatherReport::MAX_DAYS_AHEAD));

        $reports = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $start->addDays($offset);

            $report = $this->handle($destination, $date);

            if ($report !== null) {
                $reports[] = $report;
            }
        }

        return $reports;
    }
}
