<?php

namespace App\Support;

use App\Models\Interest;
use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters the browse page can apply. Every value comes from the query
 * string, so the same filters can be shared as a link and survive a refresh.
 */
class TourFilters
{
    /**
     * The status filter's own values. These are not trip statuses: they
     * say whether the list shows only open trips or all of them.
     */
    public const STATUS_OPEN_ONLY = 'open';

    public const STATUS_ALL = 'all';

    public function __construct(
        public readonly ?string $keyword = null,
        public readonly ?string $destination = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?int $budgetMin = null,
        public readonly ?int $budgetMax = null,
        public readonly ?string $tripType = null,
        public readonly ?int $minSeats = null,
        public readonly bool $onlyOpen = true,
    ) {}

    /**
     * Read the filters out of the request, ignoring anything blank so the
     * URL stays clean.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            keyword: self::text($request->query('q')),
            destination: self::text($request->query('destination')),
            from: self::date($request->query('from')),
            to: self::date($request->query('to')),
            budgetMin: self::integer($request->query('budget_min')),
            budgetMax: self::integer($request->query('budget_max')),
            tripType: self::text($request->query('trip_type')),
            minSeats: self::integer($request->query('min_seats')),
            // The checkbox is present in the query string when it is ticked,
            // so "open" is the default and "all" opts out of it.
            onlyOpen: $request->query('status') !== self::STATUS_ALL,
        );
    }

    /**
     * The filters as the front end needs them, so the form can be rebuilt
     * from the URL after a refresh.
     */
    public function toArray(): array
    {
        return [
            'q' => $this->keyword,
            'destination' => $this->destination,
            'from' => $this->from,
            'to' => $this->to,
            'budget_min' => $this->budgetMin,
            'budget_max' => $this->budgetMax,
            'trip_type' => $this->tripType,
            'min_seats' => $this->minSeats,
            'status' => $this->onlyOpen ? self::STATUS_OPEN_ONLY : self::STATUS_ALL,
        ];
    }

    /**
     * Narrow the trip query down to the filters.
     */
    public function apply(Builder $query): Builder
    {
        if ($this->onlyOpen) {
            $query->where('status', TourPlan::STATUS_OPEN)
                ->where('start_date', '>=', today());
        }

        if ($this->keyword) {
            // LIKE with the wildcard on both sides cannot use an index, but
            // the trip table is small and the word has to be found anywhere
            // in the text.
            $like = '%'.str_replace('%', '\%', $this->keyword).'%';

            $query->where(function (Builder $query) use ($like): void {
                $query->where('title', 'like', $like)
                    ->orWhere('destination', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        if ($this->destination) {
            $query->where('destination', 'like', $this->destination.'%');
        }

        if ($this->from) {
            // "Departing on or after" is about the start of the trip, not
            // the end of it.
            $query->where('start_date', '>=', $this->from);
        }

        if ($this->to) {
            $query->where('start_date', '<=', $this->to);
        }

        if ($this->budgetMin) {
            // A trip with no lower limit is not excluded by a budget
            // floor, but a trip that starts above the floor is.
            $query->where(function (Builder $query): void {
                $query->whereNull('budget_min')
                    ->orWhere('budget_min', '>=', $this->budgetMin);
            });
        }

        if ($this->budgetMax) {
            // A trip with no upper limit is not excluded by a budget cap,
            // but a trip with a limit above the cap is.
            $query->where(function (Builder $query): void {
                $query->whereNull('budget_max')
                    ->orWhere('budget_max', '<=', $this->budgetMax);
            });
        }

        if ($this->tripType) {
            $query->where('trip_type', $this->tripType);
        }

        if ($this->minSeats) {
            // The seats left are `max_members` less the accepted count,
            // and the accepted count is a grouped subquery rather than a
            // column — so the comparison is made against the subquery
            // directly.
            //
            // The subquery is written out as SQL rather than bound as a
            // parameter: a builder cannot be cast to a string, and the
            // values in it are the two constants below.
            $accepted = '(select count(*) from interests'
                .' where interests.tour_plan_id = tour_plans.id'
                .' and interests.status = '.var_export(Interest::STATUS_ACCEPTED, true).')';

            $query->whereRaw(
                'tour_plans.max_members - '.$accepted.' >= ?',
                [$this->minSeats],
            );
        }

        return $query;
    }

    /**
     * The destinations that have trips on them, so the filter can offer a
     * list instead of a free-text box.
     *
     * Only the findable trips count — a destination that only appears on
     * trips nobody may see is not a destination anybody can search for.
     *
     * @return list<string>
     */
    public static function destinations(): array
    {
        return TourPlan::query()
            ->where('visibility', TourPlan::VISIBILITY_PUBLIC)
            ->whereNotNull('destination')
            ->distinct()
            ->orderBy('destination')
            ->pluck('destination')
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

    private static function date(mixed $value): ?string
    {
        $value = self::text($value);

        if ($value === null) {
            return null;
        }

        // An unparseable date would make the query fail, so it is dropped.
        return date_parse($value)['error_count'] > 0 ? null : $value;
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
