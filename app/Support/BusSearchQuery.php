<?php

namespace App\Support;

use App\Models\BusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters the bus search can apply. Every value comes from the query
 * string, so a search can be shared as a link and survive a refresh.
 */
class BusSearchQuery
{
    public function __construct(
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?string $date = null,
        public readonly ?string $class = null,
    ) {}

    /**
     * Read the search out of the request, ignoring anything blank so the
     * URL stays clean.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            from: self::text($request->query('from')),
            to: self::text($request->query('to')),
            date: self::date($request->query('date')),
            class: self::class($request->query('class')),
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
            'from' => $this->from,
            'to' => $this->to,
            'date' => $this->date,
            'class' => $this->class,
        ];
    }

    /**
     * Narrow the service query down to the search.
     */
    public function apply(Builder $query): Builder
    {
        if ($this->from) {
            $query->where('from_terminal', 'like', $this->from.'%');
        }

        if ($this->to) {
            $query->where('to_terminal', 'like', $this->to.'%');
        }

        if ($this->class) {
            $query->where('class', $this->class);
        }

        return $query;
    }

    /**
     * The services that match the search, soonest first.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, BusService>
     */
    public function services(): \Illuminate\Database\Eloquent\Collection
    {
        return BusService::query()
            ->with('provider')
            ->tap(fn (Builder $query): Builder => $this->apply($query))
            ->orderBy('departure_time')
            ->get();
    }

    /**
     * The terminals that have services on them, so the search can offer a
     * list instead of a free-text box.
     *
     * @return list<string>
     */
    public static function terminals(): array
    {
        $from = BusService::query()
            ->distinct()
            ->orderBy('from_terminal')
            ->pluck('from_terminal')
            ->all();

        $to = BusService::query()
            ->distinct()
            ->orderBy('to_terminal')
            ->pluck('to_terminal')
            ->all();

        return array_values(array_unique([...$from, ...$to]));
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

    private static function class(mixed $value): ?string
    {
        $value = self::text($value);

        if ($value === null || ! in_array($value, BusService::CLASSES, true)) {
            return null;
        }

        return $value;
    }
}
