<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The emergency numbers and services for a destination.
 *
 * **Everything here comes from `config/safety.php`.** There is no live
 * lookup, because a number that cannot be checked at the moment it is
 * needed is worse than one a person checked and dated.
 *
 * The point of this class is the honesty:
 *
 * - The date the numbers were last reviewed is carried through, and
 *   the page shows it.
 * - A number that is old enough to need checking again is marked as
 *   such rather than being hidden or quietly passed off as current.
 * - A resource with no number is still listed — "ask locally" is
 *   useful information, and a gap in the table is worse than an
 *   honest admission that there is no single number to give.
 */
class EmergencyResources
{
    /**
     * The resources for a place.
     *
     * @return array<string, mixed>
     */
    public static function forDestination(?string $destination): array
    {
        $country = self::countryFor($destination);

        $config = config('safety.countries.'.$country);

        if (! is_array($config)) {
            // The default country is missing from the config, which is
            // a mistake in the config rather than anything the
            // traveller did. The page still renders.
            return self::empty();
        }

        $reviewedAt = isset($config['reviewed_at'])
            ? Carbon::parse($config['reviewed_at'])
            : null;

        return [
            'country_code' => $country,
            'country_name' => $config['name'] ?? $country,
            'reviewed_at' => $reviewedAt?->toDateString(),
            'needs_review' => self::needsReview($reviewedAt),
            'source' => $config['source'] ?? null,
            'emergency' => self::formatList($config['emergency'] ?? []),
            'resources' => self::formatList($config['resources'] ?? []),
            // The places the numbers are configured for, so the reader
            // can pick one from a list instead of guessing what to type.
            'places' => self::places(),
        ];
    }

    /**
     * Every place the numbers are configured for, across every country.
     *
     * @return list<string>
     */
    public static function places(): array
    {
        $places = [];

        foreach ((array) config('safety.places', []) as $countryPlaces) {
            foreach ((array) $countryPlaces as $place) {
                $places[] = (string) $place;
            }
        }

        sort($places);

        return array_values(array_unique($places));
    }

    /**
     * Which country a destination is in.
     *
     * The destination is free text, so it is matched against the
     * places we know. A place we do not recognise falls back to the
     * default country — and the page says which one it used, so
     * nobody is left thinking the numbers are for somewhere else.
     */
    public static function countryFor(?string $destination): string
    {
        $default = config('safety.default_country', 'BD');

        if ($destination === null || trim($destination) === '') {
            return $default;
        }

        $needle = mb_strtolower(trim($destination));

        foreach ((array) config('safety.places', []) as $country => $places) {
            foreach ((array) $places as $place) {
                if (str_contains($needle, mb_strtolower($place))) {
                    return $country;
                }
            }
        }

        return $default;
    }

    /**
     * Whether the numbers are old enough to want checking again.
     */
    public static function needsReview(?Carbon $reviewedAt): bool
    {
        if ($reviewedAt === null) {
            return true;
        }

        $days = (int) config('safety.review_after_days', 365);

        return $reviewedAt->diffInDays(now()) > $days;
    }

    /**
     * The list of numbers, each with its label and its note.
     *
     * @param  array<int, array<string, mixed>>  $entries
     * @return list<array<string, mixed>>
     */
    private static function formatList(array $entries): array
    {
        return collect($entries)
            ->map(fn (array $entry): array => [
                'label' => $entry['label'] ?? '',
                'number' => $entry['number'] ?? null,
                'note' => $entry['note'] ?? null,
                'kind' => $entry['kind'] ?? 'emergency',
                // A resource with no number cannot be dialled, and the
                // reader deserves to know that before they look for it.
                'has_number' => ! empty($entry['number']),
            ])
            ->values()
            ->all();
    }

    /**
     * The empty shape, for a destination we have nothing for.
     *
     * @return array<string, mixed>
     */
    private static function empty(): array
    {
        return [
            'country_code' => null,
            'country_name' => null,
            'reviewed_at' => null,
            'needs_review' => true,
            'source' => null,
            'emergency' => [],
            'resources' => [],
            'places' => self::places(),
        ];
    }
}
