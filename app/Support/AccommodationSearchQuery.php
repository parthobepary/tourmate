<?php

namespace App\Support;

use App\Models\AccommodationListing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters the accommodation search can apply.
 *
 * Every value comes from the query string, so a search can be shared as
 * a link and survive a refresh — the same rule the browse page and the
 * bus search follow.
 *
 * The filters are the ones the spec names: **destination, type,
 * capacity, amenities and budget.**
 */
class AccommodationSearchQuery
{
    /**
     * @param  list<string>  $amenities  the amenities the place must have.
     * @param  list<string>  $types  the kinds of place to include.
     */
    public function __construct(
        public readonly ?string $destination = null,
        public readonly ?string $locality = null,
        public readonly ?string $type = null,
        public readonly ?int $capacity = null,
        public readonly ?int $budget = null,
        public readonly array $amenities = [],
        public readonly bool $sponsoredFirst = true,
    ) {}

    /**
     * Read the search out of the request, ignoring anything blank so the
     * URL stays clean.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            destination: self::text($request->query('destination')),
            locality: self::text($request->query('locality')),
            type: self::type($request->query('type')),
            capacity: self::number($request->query('capacity')),
            budget: self::number($request->query('budget')),
            amenities: self::amenities($request->query('amenities')),
        );
    }

    /**
     * The search as the front end needs it, so the form can be rebuilt
     * from the URL after a refresh.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'destination' => $this->destination,
            'locality' => $this->locality,
            'type' => $this->type,
            'capacity' => $this->capacity,
            'budget' => $this->budget,
            'amenities' => $this->amenities,
        ];
    }

    /**
     * Narrow the listing query down to the search.
     */
    public function apply(Builder $query): Builder
    {
        if ($this->destination !== null) {
            $query->where('destination', 'like', $this->destination.'%');
        }

        if ($this->locality !== null) {
            $query->where('locality', 'like', $this->locality.'%');
        }

        if ($this->type !== null) {
            $query->where('type', $this->type);
        }

        // A place that sleeps fewer than the group needs is no use, so
        // the capacity is a floor rather than an exact match.
        if ($this->capacity !== null) {
            $query->where('capacity', '>=', $this->capacity);
        }

        // The budget is a ceiling on the **lowest** price of the range,
        // because a place whose cheapest room is over the budget cannot
        // work for the group.
        //
        // The price filter only ever sees listings whose price has been
        // verified. A listing with an unverified price is not hidden by
        // a budget filter — it is simply not filtered on price at all,
        // because nobody knows what it costs.
        if ($this->budget !== null) {
            $query->where(function (Builder $inner): void {
                $inner->where(function (Builder $unverified): void {
                    $unverified->where('price_verified', false)
                        ->orWhereNull('price_verified');
                })->orWhere(function (Builder $verified): void {
                    $verified->where('price_verified', true)
                        ->whereNotNull('price_min')
                        ->where('price_min', '<=', $this->budget);
                });
            });
        }

        // Every amenity asked for must be on the place. The list is
        // stored as JSON, so it is matched as a string — which is safe
        // here because the values are a fixed list of slugs, so a
        // partial match cannot match another amenity.
        foreach ($this->amenities as $amenity) {
            $query->where('amenities', 'like', '%"'.$amenity.'"%');
        }

        return $query;
    }

    /**
     * The listings that match the search.
     *
     * Only approved listings are shown to a traveller. A listing that
     * has not been checked by a moderator is invisible to everybody but
     * the moderator and the provider who owns it.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, AccommodationListing>
     */
    public function listings(): \Illuminate\Database\Eloquent\Collection
    {
        return AccommodationListing::query()
            ->with('provider')
            ->where('is_approved', true)
            ->where('is_active', true)
            ->tap(fn (Builder $query): Builder => $this->apply($query))
            // A sponsored listing is labelled as one, and it is shown
            // first — but it is never dressed up as an organic result.
            ->orderByDesc('is_sponsored')
            ->orderByDesc('rating')
            ->orderBy('name')
            ->get();
    }

    /**
     * The destinations that have listings on them, so the search can
     * offer a list instead of a free-text box.
     *
     * @return list<string>
     */
    public static function destinations(): array
    {
        return AccommodationListing::query()
            ->where('is_approved', true)
            ->distinct()
            ->orderBy('destination')
            ->pluck('destination')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The localities that have listings on them.
     *
     * @return list<string>
     */
    public static function localities(): array
    {
        return AccommodationListing::query()
            ->where('is_approved', true)
            ->distinct()
            ->orderBy('locality')
            ->pluck('locality')
            ->filter()
            ->values()
            ->all();
    }

    private static function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * A number from the query string, or nothing.
     *
     * A value that is not a number is dropped rather than passed to the
     * query, where it would either fail or quietly match everything.
     */
    private static function number(mixed $value): ?int
    {
        $value = self::text($value);

        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number > 0 ? $number : null;
    }

    /**
     * A type the app knows about, or nothing.
     */
    private static function type(mixed $value): ?string
    {
        $value = self::text($value);

        if ($value === null || ! in_array($value, AccommodationListing::TYPES, true)) {
            return null;
        }

        return $value;
    }

    /**
     * The amenities asked for.
     *
     * An amenity the app does not know about is dropped, so a crafted
     * URL cannot put a strange string into the query.
     *
     * @return list<string>
     */
    private static function amenities(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->filter(fn (mixed $amenity): bool => is_string($amenity))
            ->map(fn (string $amenity): string => trim($amenity))
            ->filter(fn (string $amenity): bool => in_array($amenity, AccommodationListing::AMENITIES, true))
            ->unique()
            ->values()
            ->all();
    }
}
