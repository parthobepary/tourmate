<?php

namespace App\Support;

use App\Models\Interest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters the traveller directory can apply.
 *
 * Every value comes from the query string, so a search can be shared as a
 * link and survive a refresh — the same rule the trip filters follow.
 *
 * **Nothing here is a protected trait.** The filters are on how a person
 * likes to travel, what they are interested in, how fast they move and
 * what they will spend. Gender, religion, ethnicity and the rest are
 * never matched on, and there is no filter that could reach them.
 */
class PartnerFilters
{
    public function __construct(
        public readonly ?string $keyword = null,
        public readonly ?string $travelStyle = null,
        public readonly ?string $pace = null,
        public readonly ?int $budgetMin = null,
        public readonly ?int $budgetMax = null,
        public readonly ?string $interest = null,
        public readonly ?string $city = null,
    ) {}

    /**
     * Read the filters out of the request, ignoring anything blank.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            keyword: self::text($request->query('q')),
            travelStyle: self::text($request->query('travel_style')),
            pace: self::text($request->query('pace')),
            budgetMin: self::integer($request->query('budget_min')),
            budgetMax: self::integer($request->query('budget_max')),
            interest: self::text($request->query('interest')),
            city: self::text($request->query('city')),
        );
    }

    /**
     * The filters as the front end needs them.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'q' => $this->keyword,
            'travel_style' => $this->travelStyle,
            'pace' => $this->pace,
            'budget_min' => $this->budgetMin,
            'budget_max' => $this->budgetMax,
            'interest' => $this->interest,
            'city' => $this->city,
        ];
    }

    /**
     * Narrow the traveller query down to the filters.
     *
     * @param  Builder<User>  $query
     */
    public function apply(Builder $query): Builder
    {
        if ($this->keyword) {
            // The name and the city are searched. The bio is not: a
            // half-written sentence is not a field anybody filters on.
            $like = '%'.str_replace('%', '\%', $this->keyword).'%';

            $query->where(function (Builder $query) use ($like): void {
                $query->where('name', 'like', $like)
                    ->orWhere('city', 'like', $like);
            });
        }

        if ($this->travelStyle) {
            $query->where('travel_style', $this->travelStyle);
        }

        if ($this->pace) {
            $query->where('pace', $this->pace);
        }

        if ($this->budgetMin) {
            // A traveller with no floor is not excluded by a budget
            // minimum, but one who starts above it is.
            $query->where(function (Builder $query): void {
                $query->whereNull('budget_min')
                    ->orWhere('budget_min', '>=', $this->budgetMin);
            });
        }

        if ($this->budgetMax) {
            $query->where(function (Builder $query): void {
                $query->whereNull('budget_max')
                    ->orWhere('budget_max', '<=', $this->budgetMax);
            });
        }

        if ($this->interest) {
            $query->whereHas(
                'travelInterests',
                fn (Builder $query) => $query->where('interest', $this->interest),
            );
        }

        if ($this->city) {
            $query->where('city', 'like', $this->city.'%');
        }

        return $query;
    }

    /**
     * The interests travellers have named, so the filter can offer a list
     * instead of a free-text box.
     *
     * @return list<string>
     */
    public static function interests(): array
    {
        return \App\Models\UserTravelInterest::query()
            ->distinct()
            ->orderBy('interest')
            ->pluck('interest')
            ->all();
    }

    /**
     * The cities travellers have named, for the same reason.
     *
     * @return list<string>
     */
    public static function cities(): array
    {
        return User::query()
            ->where('discoverable', true)
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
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

    private static function integer(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $value = (int) $value;

        return $value > 0 ? $value : null;
    }
}
