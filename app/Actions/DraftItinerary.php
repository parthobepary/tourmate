<?php

namespace App\Actions;

use App\Models\TourPlan;
use App\Support\AnthropicClient;
use App\Support\Money;

/**
 * Proposes a draft itinerary for a trip.
 *
 * The model writes a **draft**. It never writes to the database — the
 * draft comes back to the browser as a proposal, and the user has to
 * confirm it before anything is saved. That is the rule the roadmap
 * asks for, and it is also the only safe one: a model that can write
 * straight to the plan can put a made-up place, a made-up price or a
 * made-up timetable in front of the group.
 *
 * Everything the model returns is checked before it is shown:
 *
 * - A day must have a title and a number inside the trip's own range.
 * - A stop must have a title, and its times must be real times.
 * - An estimated cost must be a non-negative whole number of minor
 *   units, and its category must be one the app knows.
 * - A place is a **name the model wrote**, never a place id. There is
 *   no trusted place catalogue in this project, so nothing can be
 *   marked as verified, and the interface says so.
 */
class DraftItinerary
{
    public function __construct(
        private readonly AnthropicClient $client,
    ) {}

    /**
     * The categories a stop's estimate may fall under.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'transport',
        'accommodation',
        'food',
        'tickets',
        'shopping',
        'other',
    ];

    /**
     * The draft for a trip.
     *
     * @param  array<string, mixed>  $preferences  What the group asked for.
     * @return array{days: list<array<string, mixed>>, budget: list<array<string, mixed>>, notes: string|null, error: string|null}
     */
    public function handle(TourPlan $tour, array $preferences = []): array
    {
        if (! $this->client->isConfigured()) {
            return [
                'days' => [],
                'budget' => [],
                'notes' => null,
                'error' => 'The itinerary assistant is not set up on this server.',
            ];
        }

        $answer = $this->client->ask(
            system: $this->systemPrompt(),
            payload: $this->payload($tour, $preferences),
            schema: $this->schema(),
        );

        if (! $answer->isOk()) {
            // The model was asked and did not come back with anything
            // we can read. The user is told plainly rather than being
            // shown an empty draft that looks like the model had nothing
            // to say.
            return [
                'days' => [],
                'budget' => [],
                'notes' => null,
                'error' => $answer->reason === 'unreachable'
                    ? 'The assistant could not be reached. Your plan is unchanged.'
                    : 'The assistant did not return a usable draft. Your plan is unchanged.',
            ];
        }

        $data = $answer->data ?? [];

        $days = $this->cleanDays($data['days'] ?? [], $tour);
        $budget = $this->cleanBudget($data['budget'] ?? []);

        if ($days === [] && $budget === []) {
            return [
                'days' => [],
                'budget' => [],
                'notes' => null,
                'error' => 'The assistant did not return a usable draft. Your plan is unchanged.',
            ];
        }

        $notes = is_string($data['notes'] ?? null) ? trim($data['notes']) : null;

        $currency = $tour->currency ?: Money::DEFAULT_CURRENCY;

        return [
            // The amounts are formatted on the server, so the browser
            // shows a taka amount and not a count of paisa.
            'days' => $this->withDisplay($days, $currency),
            'budget' => $this->withBudgetDisplay($budget, $currency),
            'notes' => $notes === '' ? null : $notes,
            'error' => null,
        ];
    }

    /**
     * The days, with each stop's amount shown in the currency.
     *
     * @param  list<array<string, mixed>>  $days
     * @return list<array<string, mixed>>
     */
    private function withDisplay(array $days, string $currency): array
    {
        return array_map(function (array $day) use ($currency): array {
            $day['stops'] = array_map(function (array $stop) use ($currency): array {
                $stop['estimated_cost_display'] = $stop['estimated_cost'] === null
                    ? null
                    : Money::display($stop['estimated_cost'], $currency);

                return $stop;
            }, $day['stops'] ?? []);

            return $day;
        }, $days);
    }

    /**
     * The budget lines, with each amount shown in the currency.
     *
     * @param  list<array<string, mixed>>  $budget
     * @return list<array<string, mixed>>
     */
    private function withBudgetDisplay(array $budget, string $currency): array
    {
        return array_map(function (array $line) use ($currency): array {
            $line['estimated_amount_display'] = Money::display($line['estimated_amount'], $currency);

            return $line;
        }, $budget);
    }

    /**
     * The context sent to the model.
     *
     * Only what the group actually told us — the trip's own fields and
     * the preferences they typed. Nothing about the user, nothing about
     * their account, and nothing that identifies them.
     *
     * @param  array<string, mixed>  $preferences
     * @return array<string, mixed>
     */
    private function payload(TourPlan $tour, array $preferences): array
    {
        $days = $this->tripLength($tour);

        return [
            'trip' => [
                'title' => $tour->title,
                'destination' => $tour->destination,
                'departure_from' => $tour->departure_from,
                'start_date' => $tour->start_date?->toDateString(),
                'end_date' => $tour->end_date?->toDateString(),
                'length_days' => $days,
                'group_size' => $tour->max_members,
                'currency' => $tour->currency ?: Money::DEFAULT_CURRENCY,
                'budget_min' => $tour->budget_min,
                'budget_max' => $tour->budget_max,
            ],
            'preferences' => $preferences,
        ];
    }

    /**
     * How many days the trip runs for.
     */
    private function tripLength(TourPlan $tour): int
    {
        if ($tour->start_date === null || $tour->end_date === null) {
            return 1;
        }

        // Both ends count — a trip from the 1st to the 3rd is three days.
        return (int) $tour->start_date->diffInDays($tour->end_date) + 1;
    }

    /**
     * The days of the draft, cleaned.
     *
     * A day with no title is dropped, and a day beyond the trip's own
     * length is dropped with it — the model does not get to invent a
     * fourteenth day for a three-day trip, and a draft that runs past
     * the end date would not be a plan for *this* trip.
     *
     * @param  mixed  $raw
     * @return list<array<string, mixed>>
     */
    private function cleanDays(mixed $raw, TourPlan $tour): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $max = max(1, $this->tripLength($tour));

        $days = [];

        foreach ($raw as $day) {
            if (! is_array($day)) {
                continue;
            }

            $title = trim((string) ($day['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            // The trip only runs for so long. A day past the end is not
            // a suggestion, it is a day the group does not have.
            if (count($days) >= $max) {
                break;
            }

            $days[] = [
                // The day numbers are 1, 2, 3 in order. The model's own
                // numbering is ignored, because a draft that skips a day
                // reads as broken.
                'day_number' => count($days) + 1,
                'title' => mb_substr($title, 0, 200),
                'description' => $this->text($day['description'] ?? null, 1000),
                'place' => $this->text($day['place'] ?? null, 200),
                'stops' => $this->cleanStops($day['stops'] ?? []),
            ];
        }

        return $days;
    }

    /**
     * The stops of one day, cleaned.
     *
     * The stops come back in the order the model wrote them, and the
     * model does not always write them in time order — a ride to the
     * next place can end up after the lunch it was for. A day is read
     * top to bottom, so the stops are put in time order here: the ones
     * with a planned time in the order of that time, and the ones
     * without a time where they were, at the end.
     *
     * @param  mixed  $raw
     * @return list<array<string, mixed>>
     */
    private function cleanStops(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $stops = [];

        foreach ($raw as $stop) {
            if (! is_array($stop)) {
                continue;
            }

            $title = trim((string) ($stop['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $cost = $stop['estimated_cost'] ?? null;

            $stops[] = [
                'title' => mb_substr($title, 0, 200),
                'place' => $this->text($stop['place'] ?? null, 200),
                'starts_at' => $this->time($stop['starts_at'] ?? null),
                'ends_at' => $this->time($stop['ends_at'] ?? null),
                'duration_minutes' => $this->minutes($stop['duration_minutes'] ?? null),
                'note' => $this->text($stop['note'] ?? null, 1000),
                // A cost that is not a number is dropped rather than
                // turned into zero, so a missing estimate is not shown
                // as "this is free".
                'estimated_cost' => is_numeric($cost) ? max(0, (int) $cost) : null,
                'category' => in_array($stop['category'] ?? null, self::CATEGORIES, true)
                    ? $stop['category']
                    : 'other',
            ];
        }

        return $this->inTimeOrder($stops);
    }

    /**
     * The stops of a day, in the order the day is read.
     *
     * A stop with a planned time comes first, earliest time first. A
     * stop without one has nowhere to sit in the order, so it goes
     * last — after the timed part of the day — and keeps the order the
     * model wrote it in.
     *
     * @param  list<array<string, mixed>>  $stops
     * @return list<array<string, mixed>>
     */
    private function inTimeOrder(array $stops): array
    {
        $timed = [];
        $untimed = [];

        foreach ($stops as $stop) {
            if ($stop['starts_at'] === null) {
                $untimed[] = $stop;

                continue;
            }

            $timed[] = $stop;
        }

        usort($timed, fn (array $a, array $b): int => strcmp($a['starts_at'], $b['starts_at']));

        $ordered = [...$timed, ...$untimed];

        // The positions are set after the sort, so the stored order and
        // the shown order are the same thing.
        foreach ($ordered as $position => $stop) {
            $ordered[$position]['position'] = $position;
        }

        return $ordered;
    }

    /**
     * The budget lines of the draft, cleaned.
     *
     * @param  mixed  $raw
     * @return list<array<string, mixed>>
     */
    private function cleanBudget(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $lines = [];
        $seen = [];

        foreach ($raw as $line) {
            if (! is_array($line)) {
                continue;
            }

            $category = $line['category'] ?? null;

            if (! in_array($category, self::CATEGORIES, true)) {
                continue;
            }

            // One line per category — the table has a unique key on it.
            if (isset($seen[$category])) {
                continue;
            }

            $amount = $line['estimated_amount'] ?? null;

            if (! is_numeric($amount)) {
                continue;
            }

            $seen[$category] = true;

            $lines[] = [
                'category' => $category,
                'estimated_amount' => max(0, (int) $amount),
                'is_per_person' => (bool) ($line['is_per_person'] ?? false),
                'note' => $this->text($line['note'] ?? null, 500),
            ];
        }

        return $lines;
    }

    /**
     * A time as `HH:MM`, or nothing.
     */
    private function time(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (! preg_match('/^\d{1,2}:\d{2}$/', $value)) {
            return null;
        }

        [$hour, $minute] = explode(':', $value);

        $hour = (int) $hour;
        $minute = (int) $minute;

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    /**
     * A duration in minutes, or nothing.
     */
    private function minutes(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        return max(0, min(1440, (int) $value));
    }

    /**
     * A piece of text, trimmed and shortened.
     */
    private function text(mixed $value, int $limit): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $limit);
    }

    /**
     * The schema the model must answer with.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        $stop = [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'place' => ['type' => 'string'],
                'starts_at' => ['type' => 'string'],
                'ends_at' => ['type' => 'string'],
                'duration_minutes' => ['type' => 'integer'],
                'note' => ['type' => 'string'],
                'estimated_cost' => ['type' => 'integer'],
                'category' => ['type' => 'string', 'enum' => self::CATEGORIES],
            ],
            'required' => ['title'],
            'additionalProperties' => false,
        ];

        return [
            'type' => 'object',
            'properties' => [
                'days' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string'],
                            'description' => ['type' => 'string'],
                            'place' => ['type' => 'string'],
                            'stops' => ['type' => 'array', 'items' => $stop],
                        ],
                        'required' => ['title'],
                        'additionalProperties' => false,
                    ],
                ],
                'budget' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'category' => ['type' => 'string', 'enum' => self::CATEGORIES],
                            'estimated_amount' => ['type' => 'integer'],
                            'is_per_person' => ['type' => 'boolean'],
                            'note' => ['type' => 'string'],
                        ],
                        'required' => ['category', 'estimated_amount'],
                        'additionalProperties' => false,
                    ],
                ],
                'notes' => ['type' => 'string'],
            ],
            'required' => ['days'],
            'additionalProperties' => false,
        ];
    }

    /**
     * The rules the model is given.
     */
    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        You draft itineraries for small group trips.

        You will be given a trip: where it goes, when, how many people
        are going, and what the group said they want. Write a draft
        day-by-day plan for it.

        Rules:
        - This is a DRAFT. The traveller reads it and decides what to
          keep, so make it concrete and easy to edit.
        - Use exactly as many days as the trip runs for. Never add days.
        - Every stop needs a title. A place is a name you write, like
          "Sajek Hill" or "the old bazaar" — never a place id, a
          booking id, a coordinate, or the name of a specific hotel,
          restaurant or tour operator. You have no way of checking that
          a business exists, so do not claim that it does.
        - estimated_cost is in the trip's currency and is a rough
          estimate for the whole group, in the currency's smallest unit
          (paisa for the taka, cents for most others). For example,
          500 taka is 50000. If you do not know a figure, leave the cost
          out rather than guessing a precise one.
        - Times are in 24-hour "HH:MM" form, in the local time of the
          destination. duration_minutes is how long the stop takes.
          Put the stops of a day in the order they happen — the stops
          are sorted by their planned time, so a ride that comes after
          lunch must be written after it.
        - category is one of: transport, accommodation, food, tickets,
          shopping, other.
        - The budget lines are rough totals for the whole trip, again in
          the smallest unit, unless is_per_person is true.
        - Keep the notes to two or three sentences, plain and friendly.
          Write them in whole amounts — "about 12,000 taka" — and never
          mention paisa, cents or the smallest unit. The traveller reads
          the notes, not the numbers behind them.
        PROMPT;
    }
}
