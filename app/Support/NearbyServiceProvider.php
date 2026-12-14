<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * The hospitals, police stations and pharmacies near a place.
 *
 * The spec for this phase is careful: nearby services are shown **only
 * when reliable, sourced data is available**. A made-up hospital is
 * worse than no hospital, because somebody in trouble will believe it.
 *
 * So this asks the provider for places it can point at — each one comes
 * back with the source it was read from — and an answer that cannot be
 * sourced is dropped rather than shown.
 */
class NearbyServiceProvider
{
    /**
     * How long an answer is good for.
     */
    public const CACHE_MINUTES = 120;

    /**
     * The provider's name, shown next to everything it supplied.
     */
    public const PROVIDER_NAME = 'Anthropic web search';

    /**
     * The kinds of place this looks for.
     *
     * @var list<string>
     */
    public const KINDS = ['hospital', 'police_station', 'pharmacy'];

    /**
     * The readable names for those kinds.
     *
     * @return array<string, string>
     */
    public static function kindLabels(): array
    {
        return [
            'hospital' => 'Hospitals',
            'police_station' => 'Police stations',
            'pharmacy' => 'Pharmacies',
        ];
    }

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
     * The services near a place.
     *
     * @return list<array<string, mixed>>
     */
    public function nearby(string $place, float $latitude, float $longitude, int $radiusKm = 5): array
    {
        $place = trim($place);

        if ($place === '' || ! $this->isConfigured()) {
            return [];
        }

        $radiusKm = max(1, min($radiusKm, 25));

        $cacheKey = 'nearby:'.sha1(strtolower($place).'|'.$latitude.'|'.$longitude.'|'.$radiusKm);

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $answer = $this->client->structuredWithWebSearch(
            system: $this->prompt(),
            payload: [
                'place' => $place,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'radius_km' => $radiusKm,
            ],
            schema: $this->schema(),
        );

        $services = $this->clean($answer['services'] ?? null);

        Cache::put($cacheKey, $services, now()->addMinutes(self::CACHE_MINUTES));

        return $services;
    }

    /**
     * Keep only the services that carry a name and a source.
     *
     * A service with no source is not shown — somebody in trouble
     * deserves better than an unsourced name.
     *
     * @return list<array<string, mixed>>
     */
    private function clean(mixed $services): array
    {
        if (! is_array($services)) {
            return [];
        }

        $clean = [];

        foreach ($services as $service) {
            if (! is_array($service)) {
                continue;
            }

            $name = trim((string) ($service['name'] ?? ''));
            $source = $this->url($service['source_url'] ?? null);

            if ($name === '' || $source === null) {
                continue;
            }

            $kind = (string) ($service['kind'] ?? '');

            if (! in_array($kind, self::KINDS, true)) {
                continue;
            }

            $latitude = $service['latitude'] ?? null;
            $longitude = $service['longitude'] ?? null;

            $clean[] = [
                'name' => $name,
                'kind' => $kind,
                'latitude' => is_numeric($latitude) ? (float) $latitude : null,
                'longitude' => is_numeric($longitude) ? (float) $longitude : null,
                'address' => $this->text($service['address'] ?? null),
                'phone' => $this->text($service['phone'] ?? null),
                'source_url' => $source,
                'provider' => self::PROVIDER_NAME,
            ];
        }

        return $clean;
    }

    /**
     * A line of text, or nothing.
     */
    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * A source link, if it is one.
     */
    private function url(mixed $value): ?string
    {
        $value = $this->text($value);

        if ($value === null || ! filter_var($value, FILTER_VALIDATE_URL)) {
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
                'services' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'kind' => ['type' => 'string', 'enum' => self::KINDS],
                            'latitude' => ['type' => ['number', 'null']],
                            'longitude' => ['type' => ['number', 'null']],
                            'address' => ['type' => ['string', 'null']],
                            'phone' => ['type' => ['string', 'null']],
                            'source_url' => ['type' => ['string', 'null']],
                        ],
                        'required' => ['name', 'kind', 'latitude', 'longitude', 'address', 'phone', 'source_url'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['services'],
            'additionalProperties' => false,
        ];
    }

    private function prompt(): string
    {
        return <<<'PROMPT'
        You help travellers find emergency services near where they are
        staying.

        You will be given a place, its coordinates and a radius in
        kilometres. Find the hospitals, police stations and pharmacies
        within that radius and answer with them.

        Rules:
        - Only return services you can point at. Every service must have
          a `source_url` that is a real http or https page naming that
          service. If you cannot source a service, leave it out.
        - Never invent a name, a phone number or an address.
        - `kind` must be one of "hospital", "police_station" or
          "pharmacy".
        - Give at most 10 services, nearest first.
        - Coordinates are decimal degrees. Use null when you do not
          know them.
        PROMPT;
    }
}
