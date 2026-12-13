<?php

namespace App\Http\Requests;

use App\Models\TourPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class TourPlanRequest extends FormRequest
{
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
            'max_members' => ['required', 'integer', 'between:2,30'],
            'status' => ['nullable', Rule::in(TourPlan::STATUSES)],

            'photos' => ['nullable', 'array', 'max:9'],
            'photos.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                // The same memory trap as the cover photo.
                'dimensions:max_width=6000,max_height=6000',
            ],

            'checklist' => ['nullable', 'array', 'max:60'],
            'checklist.*.title' => ['required', 'string', 'max:200'],
            'checklist.*.note' => ['nullable', 'string', 'max:500'],

            'itinerary' => ['nullable', 'array', 'max:30'],
            'itinerary.*.day_number' => ['required', 'integer', 'between:1,60'],
            'itinerary.*.title' => ['required', 'string', 'max:200'],
            'itinerary.*.description' => ['nullable', 'string', 'max:1000'],
            'itinerary.*.place' => ['nullable', 'string', 'max:200'],

            'places' => ['nullable', 'array', 'max:40'],
            'places.*.name' => ['required', 'string', 'max:200'],
            'places.*.note' => ['nullable', 'string', 'max:500'],

            'tasks' => ['nullable', 'array', 'max:40'],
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
            'max_members.between' => 'A trip needs between 2 and 30 members.',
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

            // A blank repeater row is dropped before validation, so the
            // validator sees the same dense array the client sent and the
            // error keys line up with the rows on screen.
            'checklist' => $this->denseRows('checklist', 'title'),
            'places' => $this->denseRows('places', 'name'),
            'tasks' => $this->denseRows('tasks', 'title'),
            'itinerary' => $this->denseRows('itinerary', 'title'),
        ]);
    }

    /**
     * The rows of a repeater field with the blank ones removed.
     *
     * @return list<array<string, mixed>>
     */
    private function denseRows(string $field, string $key): array
    {
        return collect($this->input($field, []))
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
            'checklist',
            'itinerary',
            'places',
            'tasks',
            '_method',
        ]);
    }
}
