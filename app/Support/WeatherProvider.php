<?php

namespace App\Support;

use App\Models\WeatherReport;
use Carbon\CarbonImmutable;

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
     * A forecast for one destination and one date.
     *
     * The answer is stored in `weather_reports` so the same question is
     * not asked twice, and so the page can say how old the forecast is.
     *
     * @return WeatherReport|null
     */
    public function forecast(string $destination, CarbonImmutable|string $date): ?WeatherReport
    {
        $destination = trim($destination);

        if ($destination === '') {
            return null;
        }

        $date = $date instanceof CarbonImmutable
            ? $date->toDateString()
            : CarbonImmutable::parse($date)->toDateString();

        $existing = WeatherReport::query()
            ->where('destination', $destination)
            ->whereDate('for_date', $date)
            ->first();

        // A forecast that is still good is served from the table.
        if ($existing !== null && ! $existing->isStale()) {
            return $existing;
        }

        $answer = $this->client->structuredWithWebSearch(
            system: $this->prompt(),
            payload: [
                'destination' => $destination,
                'date' => $date,
            ],
            schema: $this->schema(),
        );

        $cleaned = $this->clean($answer['forecast'] ?? null);

        if ($cleaned === null) {
            // The provider did not answer. The old row, if there is one,
            // is left exactly as it was — it is still a real forecast,
            // it is just old, and the page says so.
            return $existing;
        }

        return WeatherReport::query()->updateOrCreate(
            ['destination' => $destination, 'for_date' => $date],
            [
                'high_c' => $cleaned['high_c'],
                'low_c' => $cleaned['low_c'],
                'rain_chance' => $cleaned['rain_chance'],
                'condition' => $cleaned['condition'],
                'summary' => $cleaned['summary'],
                'provider' => self::PROVIDER_NAME,
                'source_url' => $cleaned['source_url'],
                'fetched_at' => now(),
                // A forecast goes stale after a few hours. The page
                // says when it was checked, so an old one is never
                // passed off as a current one.
                'expires_at' => now()->addHours(WeatherReport::FRESH_HOURS),
            ],
        );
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
                'forecast' => [
                    'type' => 'object',
                    'properties' => [
                        'high_c' => ['type' => ['number', 'null']],
                        'low_c' => ['type' => ['number', 'null']],
                        'rain_chance' => ['type' => ['number', 'null']],
                        'condition' => ['type' => ['string', 'null']],
                        'summary' => ['type' => ['string', 'null']],
                        'source_url' => ['type' => ['string', 'null']],
                    ],
                    'required' => ['high_c', 'low_c', 'rain_chance', 'condition', 'summary', 'source_url'],
                    'additionalProperties' => false,
                ],
            ],
            'required' => ['forecast'],
            'additionalProperties' => false,
        ];
    }

    private function prompt(): string
    {
        return <<<'PROMPT'
        You report the weather for a place on a date.

        You will be given a destination and a date. Look up the
        forecast for that place and date and answer with it.

        Rules:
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
