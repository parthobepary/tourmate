<?php

namespace App\Http\Requests;

use App\Models\ItineraryStop;
use App\Models\TourPlan;
use App\Support\Entitlements;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class TourPlanRequest extends FormRequest
{
    /**
     * The most members a trip may have, whatever the plan.
     */
    public const MAX_MEMBERS = 30;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'departure_from' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                // A file-size cap alone does not bound memory: a 2MB JPEG can
                // still be 6000x4000 and decode to ~100MB. Reject the huge
                // dimensions before anything tries to decode the file.
                'dimensions:max_width=6000,max_height=6000',
            ],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'budget_min' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'budget_max' => ['nullable', 'integer', 'min:0', 'max:10000000', 'gte:budget_min'],
            // One trip has one currency. Mixing currencies inside a
            // single balance needs a conversion model, and there is no
            // rate source in this project, so the trip picks one and
            // every expense on it is in that currency.
            'currency' => ['nullable', 'string', 'size:3', Rule::in(Money::currencies())],
            'max_members' => ['required', 'integer', 'between:2,'.self::MAX_MEMBERS],
            'status' => ['nullable', Rule::in(TourPlan::STATUSES)],
            // Who may find the trip, and what kind of trip it is. Both
            // are the planner's choice.
            'visibility' => ['nullable', Rule::in(TourPlan::VISIBILITIES)],
            'trip_type' => ['nullable', Rule::in(TourPlan::TYPES)],

            // The ids of the saved photos the person took off. Anything
            // not named here stays where it is.
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],

            'photos' => ['nullable', 'array', 'max:'.$this->photoLimit()],
            'photos.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                // The same memory trap as the cover photo.
                'dimensions:max_width=6000,max_height=6000',
            ],

            'checklist' => ['nullable', 'array', 'max:60'],
            // The id of a row the client already has. It is only a hint:
            // the write only ever touches rows that belong to this trip,
            // so an id from somewhere else is ignored rather than
            // obeyed.
            'checklist.*.id' => ['nullable', 'integer'],
            'checklist.*.title' => ['required', 'string', 'max:200'],
            'checklist.*.note' => ['nullable', 'string', 'max:500'],

            'itinerary' => ['nullable', 'array', 'max:30'],
            'itinerary.*.id' => ['nullable', 'integer'],
            'itinerary.*.day_number' => ['required', 'integer', 'between:1,60'],
            'itinerary.*.title' => ['required', 'string', 'max:200'],
            'itinerary.*.description' => ['nullable', 'string', 'max:1000'],
            'itinerary.*.place' => ['nullable', 'string', 'max:200'],

            // The stops inside a day. A stop is what the group does at a
            // time in a place, and it carries the group's own estimate of
            // what it will cost.
            'itinerary.*.stops' => ['nullable', 'array', 'max:40'],
            'itinerary.*.stops.*.id' => ['nullable', 'integer'],
            'itinerary.*.stops.*.title' => ['required', 'string', 'max:200'],
            'itinerary.*.stops.*.place' => ['nullable', 'string', 'max:200'],
            'itinerary.*.stops.*.starts_at' => ['nullable', 'date_format:H:i'],
            'itinerary.*.stops.*.ends_at' => ['nullable', 'date_format:H:i'],
            'itinerary.*.stops.*.duration_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'itinerary.*.stops.*.note' => ['nullable', 'string', 'max:1000'],
            'itinerary.*.stops.*.estimated_cost' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'itinerary.*.stops.*.category' => ['nullable', 'string', Rule::in(ItineraryStop::CATEGORIES)],

            // What the group thinks the trip will cost. An estimate is
            // kept apart from the money actually spent, so the two can be
            // compared without one overwriting the other.
            'budget_estimates' => ['nullable', 'array', 'max:6'],
            'budget_estimates.*.category' => ['required', 'string', Rule::in(ItineraryStop::CATEGORIES)],
            'budget_estimates.*.estimated_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'budget_estimates.*.is_per_person' => ['nullable', 'boolean'],
            'budget_estimates.*.note' => ['nullable', 'string', 'max:500'],

            'places' => ['nullable', 'array', 'max:40'],
            'places.*.id' => ['nullable', 'integer'],
            'places.*.name' => ['required', 'string', 'max:200'],
            'places.*.note' => ['nullable', 'string', 'max:500'],

            'tasks' => ['nullable', 'array', 'max:40'],
            'tasks.*.id' => ['nullable', 'integer'],
            'tasks.*.title' => ['required', 'string', 'max:200'],
            'tasks.*.note' => ['nullable', 'string', 'max:500'],
            // The assignee comes from the browser, so the server checks
            // that the user actually exists.
            'tasks.*.assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'tasks.*.due_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'end_date.after_or_equal' => 'The end date must be on or after the start date.',
            'budget_max.gte' => 'The maximum budget must be at least the minimum budget.',
            'max_members.between' => 'A trip needs between 2 and '.self::MAX_MEMBERS.' members.',
            'start_date.after_or_equal' => 'The start date cannot be in the past.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Blank budget inputs arrive as empty strings from the form; the
        // columns are nullable, so send them through as null.
        $this->merge([
            'budget_min' => $this->input('budget_min') === '' ? null : $this->input('budget_min'),
            'budget_max' => $this->input('budget_max') === '' ? null : $this->input('budget_max'),

            // A trip without a currency is a trip in the default one.
            'currency' => strtoupper((string) ($this->input('currency') ?: Money::DEFAULT_CURRENCY)),

            // A trip nobody may find is a trip kept out of the browse
            // list. The default is the one that is findable.
            'visibility' => $this->input('visibility') ?: TourPlan::VISIBILITY_PUBLIC,

            // The plan decides how many travellers a trip may have. A
            // browser can ask for thirty on the free plan; the number
            // is reduced to what the plan allows rather than refused,
            // because a trip of eight is still a trip the person wants
            // to plan. The limit is enforced here, on the server — the
            // form's own hint is only a hint.
            'max_members' => $this->clampedMaxMembers(),

            // A blank repeater row is dropped before validation, so the
            // validator sees the same dense array the client sent and the
            // error keys line up with the rows on screen.
            'checklist' => $this->denseRows('checklist', 'title'),
            'places' => $this->denseRows('places', 'name'),
            'tasks' => $this->denseRows('tasks', 'title'),
            'itinerary' => $this->denseRows('itinerary', 'title', ['stops']),

            // The budget estimates are the same in every other respect:
            // the numbers arrive as strings from the form, and an empty
            // one means no estimate rather than zero.
            'budget_estimates' => $this->estimateRows(),
        ]);
    }

    /**
     * The most photos one trip may hold on this person's plan.
     *
     * The validation rule has to have a number in it, so the plan's
     * limit is read here. A plan with no limit still has to have a
     * number for the rule, so the ceiling of the app is used — the
     * real enforcement is in the controller, where the trip's own
     * photos are counted.
     */
    private function photoLimit(): int
    {
        $allowance = Entitlements::allowanceFor($this->user(), 'photos_per_trip');

        return $allowance === null ? 30 : max(1, $allowance);
    }

    /**
     * The number of travellers this trip may have, within the plan.
     *
     * The plan's limit is the ceiling. A number the browser sent that
     * is under the ceiling is left alone; one that is over it is
     * brought down to it. A number that is not a number at all is
     * left alone, so the validator can complain about it properly
     * rather than this quietly turning it into something valid.
     *
     * A number the app's own ceiling would refuse is **not** clamped.
     * Asking for thirty-one members is a mistake worth telling the
     * person about, and quietly turning it into eight hides it.
     */
    private function clampedMaxMembers(): mixed
    {
        $members = $this->input('max_members');

        if (! is_numeric($members)) {
            return $members;
        }

        $members = (int) $members;

        // The app's own ceiling. Beyond this the validator refuses the
        // number, and that refusal is the honest answer.
        if ($members < 2 || $members > self::MAX_MEMBERS) {
            return $members;
        }

        $allowance = Entitlements::allowanceFor($this->user(), 'travellers_per_trip');

        // No limit on this plan — nothing to clamp to.
        if ($allowance === null) {
            return $members;
        }

        return min($members, max(2, $allowance));
    }

    /**
     * The trip's budget estimates, ready to be validated.
     *
     * The amounts arrive as strings from the form, and an empty field
     * means "no estimate for this heading" rather than a zero estimate —
     * a zero estimate and no estimate say different things on the
     * budget page.
     *
     * @return list<array<string, mixed>>
     */
    private function estimateRows(): array
    {
        $rows = collect($this->input('budget_estimates', []))
            ->map(fn (mixed $row): mixed => is_array($row) ? Arr::except($row, ['_key']) : $row)
            ->filter(fn (mixed $row): bool => is_array($row) && filled(trim((string) ($row['category'] ?? ''))))
            ->values();

        return $rows->map(function (array $row): array {
            $amount = $row['estimated_amount'] ?? null;

            return [
                ...$row,
                'estimated_amount' => ($amount === null || $amount === '') ? null : (int) $amount,
                'is_per_person' => (bool) ($row['is_per_person'] ?? false),
            ];
        })->all();
    }

    /**
     * The rows of a repeater field with the blank ones removed.
     *
     * A row may carry its own nested repeater — a day carries its stops —
     * and the nested rows are pruned the same way, so the error keys line
     * up with the rows on screen at both levels.
     *
     * @param  list<string>  $nested  The nested repeater fields on a row.
     * @return list<array<string, mixed>>
     */
    private function denseRows(string $field, string $key, array $nested = []): array
    {
        return collect($this->input($field, []))
            ->map(fn (mixed $row): mixed => is_array($row) ? Arr::except($row, ['_key']) : $row)
            ->filter(fn (mixed $row): bool => is_array($row) && filled(trim((string) ($row[$key] ?? ''))))
            ->map(function (array $row) use ($nested): array {
                foreach ($nested as $child) {
                    $row[$child] = $this->denseRowsFrom($row[$child] ?? [], 'title');
                }

                return $row;
            })
            ->values()
            ->all();
    }

    /**
     * The rows of a nested repeater with the blank ones removed.
     *
     * @param  mixed  $rows
     * @return list<array<string, mixed>>
     */
    private function denseRowsFrom(mixed $rows, string $key): array
    {
        return collect(is_array($rows) ? $rows : [])
            ->map(fn (mixed $row): mixed => is_array($row) ? Arr::except($row, ['_key']) : $row)
            ->filter(fn (mixed $row): bool => is_array($row) && filled(trim((string) ($row[$key] ?? ''))))
            ->values()
            ->all();
    }

    /**
     * The fields that make up a trip. The cover image is a file and is
     * handled separately; the repeater arrays are written by their own
     * action; _method is Laravel's method spoofing field.
     *
     * @return array<string, mixed>
     */
    public function tripData(): array
    {
        return $this->safe()->except([
            'cover_image',
            'photos',
            'remove_photos',
            'checklist',
            'itinerary',
            'places',
            'tasks',
            'budget_estimates',
            '_method',
        ]);
    }
}
