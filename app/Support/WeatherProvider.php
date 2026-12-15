<?php

namespace App\Support;

use App\Models\WeatherReport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Weather, looked up through a provider.
 *
 * The provider is the Anthropic web search, reached through
 * {@see AnthropicClient::structuredWithWebSearch()}. The model does the
 * looking-up on the server, so nothing scrapes a site from here and
 * the API key never reaches the browser.
 *
 * **A forecast is only ever written from a provider's own answer.**
 * There is no such thing as a generated forecast, and this class has no
 * way to make one — if the provider does not answer, the caller gets
 * nothing at all rather than a made-up number.
 */
class WeatherProvider
{
    /**
     * The provider's name, shown next to every forecast it supplied.
     */
    public const PROVIDER_NAME = 'Anthropic web search';

    public function __construct(
        private readonly AnthropicClient $client,
    ) {}

    /**
     * Whether a provider has been configured at all.
     */
    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    /**
     * The forecasts for a destination on a list of dates.
     *
     * The days already known and still good come from `weather_reports`.
     * The rest are asked for **together, in one question** — a week used
     * to be seven questions, one after the other, which took minutes.
     *
     * @param  list<string>  $dates  As Y-m-d.
     * @param  string|null  $asker  Who is asking, so one visitor cannot
     *                              keep the provider busy.
     * @return list<WeatherReport>
     */
    public function forecasts(string $destination, array $dates, ?string $asker = null): array
    {
        $destination = trim($destination);

        if ($destination === '' || $dates === []) {
            return [];
        }

        $known = WeatherReport::query()
            ->where('destination', $destination)
            ->whereBetween('for_date', [min($dates), max($dates).' 23:59:59'])
            ->get()
            ->keyBy(fn (WeatherReport $report): string => $report->for_date->toDateString());

        $missing = array_values(array_filter(
            $dates,
            fn (string $date): bool => ! $known->has($date) || $known[$date]->isStale(),
        ));

        if ($missing !== [] && $this->mayAsk($destination, $missing, $asker)) {
            foreach ($this->ask($destination, $missing) as $date => $report) {
                $known[$date] = $report;
            }
        }

        // A day nobody could answer for is left out. An old forecast is
        // kept: it is still a real one, and the page says it is old.
        return array_values(array_filter(array_map(
            fn (string $date): ?WeatherReport => $known->get($date),
            $dates,
        )));
    }

    /**
     * Whether the provider may be asked now.
     *
     * A question that was just asked is not asked again, whether it was
     * answered or not.
     *
     * @param  list<string>  $dates
     */
    private function mayAsk(string $destination, array $dates, ?string $asker): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $question = 'weather-asked:'.sha1(mb_strtolower($destination).'|'.implode(',', $dates));

        if (Cache::has($question)) {
            return false;
        }

        if ($asker !== null && ! RateLimiter::attempt('weather:'.$asker, 10, fn (): bool => true, 3600)) {
            return false;
        }

        return Cache::add($question, true, now()->addMinutes(10));
    }

    /**
     * Ask the provider, and write down what it found.
     *
     * @param  list<string>  $dates
     * @return array<string, WeatherReport>
     */
    private function ask(string $destination, array $dates): array
    {
        $answer = $this->client->structuredWithWebSearch(
            system: $this->prompt(),
            payload: ['destination' => $destination, 'dates' => $dates],
            schema: $this->schema(),
        );

        $reports = [];

        foreach (is_array($answer['forecasts'] ?? null) ? $answer['forecasts'] : [] as $forecast) {
            $date = is_array($forecast) ? ($forecast['date'] ?? null) : null;
            $cleaned = $this->clean($forecast);

            // Only the days that were asked for, and only the first
            // answer for each.
            if ($cleaned === null || ! in_array($date, $dates, true) || isset($reports[$date])) {
                continue;
            }

            $report = WeatherReport::query()
                ->where('destination', $destination)
                ->whereDate('for_date', $date)
                ->first() ?? new WeatherReport(['destination' => $destination, 'for_date' => $date]);

            $report->fill([
                ...$cleaned,
                'provider' => self::PROVIDER_NAME,
                'fetched_at' => now(),
                // A forecast goes stale after a few hours. The page
                // says when it was checked, so an old one is never
                // passed off as a current one.
                'expires_at' => now()->addHours(WeatherReport::FRESH_HOURS),
            ])->save();

            $reports[$date] = $report;
        }

        return $reports;
    }

    /**
     * The forecast, with nothing invented added to it.
     *
     * @return array<string, mixed>|null
     */
    private function clean(mixed $forecast): ?array
    {
        if (! is_array($forecast)) {
            return null;
        }

        $high = $forecast['high_c'] ?? null;
        $low = $forecast['low_c'] ?? null;
        $rain = $forecast['rain_chance'] ?? null;

        // A forecast without a temperature is not a forecast.
        if (! is_numeric($high)) {
            return null;
        }

        $high = (float) $high;

        $low = is_numeric($low) ? (float) $low : null;

        if ($rain !== null) {
            $rain = is_numeric($rain) ? (float) $rain : null;
        }

        // A chance of rain above 100 is not a chance of rain.
        if ($rain !== null && ($rain < 0 || $rain > 100)) {
            $rain = null;
        }

        $condition = $forecast['condition'] ?? null;
        $condition = is_string($condition) && trim($condition) !== ''
            ? trim($condition)
            : null;

        $summary = $forecast['summary'] ?? null;
        $summary = is_string($summary) && trim($summary) !== ''
            ? trim($summary)
            : null;

        // A forecast with neither a condition nor a summary says
        // nothing, so it is not shown.
        if ($condition === null && $summary === null) {
            return null;
        }

        return [
            'high_c' => $high,
            'low_c' => $low,
            'rain_chance' => $rain,
            'condition' => $condition,
            'summary' => $summary,
            'source_url' => $this->url($forecast['source_url'] ?? null),
        ];
    }

    /**
     * A source link, if it is one.
     *
     * Only http and https are allowed, so a provider answer can never
     * put a `javascript:` link in front of a traveller.
     */
    private function url(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'forecasts' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'date' => ['type' => 'string'],
                            'high_c' => ['type' => ['number', 'null']],
                            'low_c' => ['type' => ['number', 'null']],
                            'rain_chance' => ['type' => ['number', 'null']],
                            'condition' => ['type' => ['string', 'null']],
                            'summary' => ['type' => ['string', 'null']],
                            'source_url' => ['type' => ['string', 'null']],
                        ],
                        'required' => ['date', 'high_c', 'low_c', 'rain_chance', 'condition', 'summary', 'source_url'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['forecasts'],
            'additionalProperties' => false,
        ];
    }

    private function prompt(): string
    {
        return <<<'PROMPT'
        You report the weather for a place on a list of dates.

        You will be given a destination and its dates. Look up one
        forecast that covers them — a page with several days on it is
        best — and answer with one entry for each date you found.

        Rules:
        - `date` is the date of the entry, written as it was given to you.
          Leave out a date you found no forecast for.
        - Only report a forecast you actually found. Never invent a
          temperature, a condition or a chance of rain.
        - `high_c` and `low_c` are in degrees Celsius.
        - `rain_chance` is a percentage between 0 and 100. Use null when
          the source does not say.
        - `condition` is a short label such as "Clear", "Rain" or
          "Cloudy". Use null when you do not know.
        - `summary` is one or two plain sentences about the day. Do not
          put advice in it — just say what the weather is.
        - `source_url` must be a real http or https page the forecast
          came from. Use null when there is none.
        PROMPT;
    }
}
