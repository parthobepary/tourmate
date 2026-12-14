<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Places, looked up through a provider.
 *
 * The provider is the Anthropic web search, reached through
 * {@see AnthropicClient::structuredWithWebSearch()}. The model does the
 * looking-up on the server, so nothing scrapes a site from here and
 * the API key never reaches the browser.
 *
 * **Nothing here is invented.** A place that comes back without a
 * position has no position — the coordinates are left null rather than
 * guessed at, and the caller is told which kind of place it got.
 *
 * Every answer is cached, because the provider costs money and a
 * traveller typing "syl" then "sylh" should not pay for two searches.
 */
class PlaceProvider
{
    /**
     * How long a place answer is good for.
     */
    public const CACHE_MINUTES = 60;

    /**
     * The provider's name, shown next to anything it supplied.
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
     * Look up places matching a query.
     *
     * A failure is not an exception — it is an empty list. The page
     * still works, it just has nothing to show.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query, string $locality = ''): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $cacheKey = 'places:search:'.sha1(strtolower($query).'|'.strtolower($locality));

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $answer = $this->client->structuredWithWebSearch(
            system: $this->searchPrompt(),
            payload: [
                'query' => $query,
                'locality' => $locality,
            ],
            schema: $this->searchSchema(),
        );

        $places = $this->cleanResults($answer['places'] ?? null);

        Cache::put($cacheKey, $places, now()->addMinutes(self::CACHE_MINUTES));

        return $places;
    }

    /**
     * Look up one place in more detail.
     *
     * @return array<string, mixed>|null
     */
    public function details(string $name, string $locality = ''): ?array
    {
        $name = trim($name);

        if ($name === '') {
            return null;
        }

        $cacheKey = 'places:details:'.sha1(strtolower($name).'|'.strtolower($locality));

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $answer = $this->client->structuredWithWebSearch(
            system: $this->detailsPrompt(),
            payload: [
                'name' => $name,
                'locality' => $locality,
            ],
            schema: $this->detailsSchema(),
        );

        $place = $this->cleanPlace($answer['place'] ?? null);

        if ($place === null) {
            return null;
        }

        Cache::put($cacheKey, $place, now()->addMinutes(self::CACHE_MINUTES));

        return $place;
    }

    /**
     * The places of a trip, looked up by the provider.
     *
     * Used to put real positions on places the group only typed a name
     * for. A name the provider cannot find is simply left without a
     * position.
     *
     * @param  list<string>  $names
     * @return list<array<string, mixed>>
     */
    public function lookupMany(array $names): array
    {
        $names = array_values(array_filter(array_map(
            fn (mixed $name): string => trim((string) $name),
            $names,
        ), fn (string $name): bool => $name !== ''));

        if ($names === [] || ! $this->isConfigured()) {
            return [];
        }

        $cacheKey = 'places:many:'.sha1(implode('|', array_map('strtolower', $names)));

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $answer = $this->client->structuredWithWebSearch(
            system: $this->manyPrompt(),
            payload: ['names' => $names],
            schema: [
                'type' => 'object',
                'properties' => [
                    'places' => [
                        'type' => 'array',
                        'items' => $this->placeProperties(),
                    ],
                ],
                'required' => ['places'],
                'additionalProperties' => false,
            ],
        );

        $places = $this->cleanResults($answer['places'] ?? null);

        Cache::put($cacheKey, $places, now()->addMinutes(self::CACHE_MINUTES));

        return $places;
    }

    /**
     * Keep only the places that carry a name, and clean each one.
     *
     * @return list<array<string, mixed>>
     */
    private function cleanResults(mixed $places): array
    {
        if (! is_array($places)) {
            return [];
        }

        $clean = [];

        foreach ($places as $place) {
            $cleaned = $this->cleanPlace($place);

            if ($cleaned !== null) {
                $clean[] = $cleaned;
            }
        }

        return $clean;
    }

    /**
     * One place, with nothing invented added to it.
     *
     * The latitude and longitude are only kept when the provider gave
     * both of them and they are inside the range the earth actually
     * has. A half answer is dropped rather than half-used.
     *
     * @return array<string, mixed>|null
     */
    private function cleanPlace(mixed $place): ?array
    {
        if (! is_array($place)) {
            return null;
        }

        $name = trim((string) ($place['name'] ?? ''));

        if ($name === '') {
            return null;
        }

        $latitude = $place['latitude'] ?? null;
        $longitude = $place['longitude'] ?? null;

        // A position is only a position when both halves are there.
        $latitude = is_numeric($latitude) ? (float) $latitude : null;
        $longitude = is_numeric($longitude) ? (float) $longitude : null;

        if ($latitude === null || $longitude === null) {
            $latitude = null;
            $longitude = null;
        } elseif ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            // Out of range means the provider was wrong. Dropping it is
            // better than drawing a pin in the sea.
            $latitude = null;
            $longitude = null;
        }

        return [
            'name' => $name,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'address' => $this->text($place['address'] ?? null),
            'locality' => $this->text($place['locality'] ?? null),
            'category' => $this->text($place['category'] ?? null),
            'source_url' => $this->url($place['source_url'] ?? null),
            'provider' => self::PROVIDER_NAME,
        ];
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
     *
     * Only http and https are allowed, so a provider answer can never
     * put a `javascript:` link in front of a traveller.
     */
    private function url(mixed $value): ?string
    {
        $value = $this->text($value);

        if ($value === null) {
            return null;
        }

        if (! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $value : null;
    }

    /**
     * The shape of one place.
     *
     * @return array<string, mixed>
     */
    private function placeProperties(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string'],
                'latitude' => ['type' => ['number', 'null']],
                'longitude' => ['type' => ['number', 'null']],
                'address' => ['type' => ['string', 'null']],
                'locality' => ['type' => ['string', 'null']],
                'category' => ['type' => ['string', 'null']],
                'source_url' => ['type' => ['string', 'null']],
            ],
            'required' => ['name', 'latitude', 'longitude', 'address', 'locality', 'category', 'source_url'],
            'additionalProperties' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function searchSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'places' => [
                    'type' => 'array',
                    'items' => $this->placeProperties(),
                ],
            ],
            'required' => ['places'],
            'additionalProperties' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailsSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'place' => $this->placeProperties(),
            ],
            'required' => ['place'],
            'additionalProperties' => false,
        ];
    }

    private function searchPrompt(): string
    {
        return <<<'PROMPT'
        You help travellers find real places to visit.

        You will be given a search query and an optional locality. Find
        the places that best match it and answer with them.

        Rules:
        - Only return places that exist. Never invent a place, a
          coordinate, an address or a link.
        - If you do not know a place's coordinates, set them to null.
          A null coordinate is better than a wrong one.
        - Coordinates must be in decimal degrees (latitude between -90
          and 90, longitude between -180 and 180).
        - Give at most 8 places, best match first.
        - `source_url` must be a real http or https page about the
          place. Use null when there is none.
        - `category` is a short label such as "landmark", "viewpoint",
          "restaurant", "hotel" or "park".
        PROMPT;
    }

    private function detailsPrompt(): string
    {
        return <<<'PROMPT'
        You help travellers learn about one real place.

        You will be given the name of a place and an optional locality.
        Answer with the details of that place.

        Rules:
        - Only return information about a place that exists. Never
          invent a coordinate, an address or a link.
        - If you do not know the coordinates, set them to null rather
          than guessing.
        - Coordinates must be in decimal degrees (latitude between -90
          and 90, longitude between -180 and 180).
        - `source_url` must be a real http or https page about the
          place. Use null when there is none.
        PROMPT;
    }

    private function manyPrompt(): string
    {
        return <<<'PROMPT'
        You help travellers put real positions on places they have only
        named.

        You will be given a list of place names. For each one, answer
        with the place if you can find it, and leave it out entirely if
        you cannot.

        Rules:
        - Only return places that exist. Never invent a place, a
          coordinate or an address.
        - If you do not know a place's coordinates, set them to null.
        - Coordinates must be in decimal degrees.
        - A name you cannot match to a real place must be left out of
          the answer entirely. An empty answer is correct when you are
          unsure.
        PROMPT;
    }
}
