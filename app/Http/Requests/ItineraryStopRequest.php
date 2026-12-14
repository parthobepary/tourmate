<?php

namespace App\Http\Requests;

use App\Models\ItineraryStop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The form for adding or changing a stop in the trip's plan.
 */
class ItineraryStopRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'place' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'note' => ['nullable', 'string', 'max:1000'],
            'estimated_cost' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'category' => ['nullable', 'string', Rule::in(ItineraryStop::CATEGORIES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starts_at.date_format' => 'The start time must be in 24-hour time, like 09:30.',
            'ends_at.date_format' => 'The end time must be in 24-hour time, like 17:00.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // Blank inputs arrive as empty strings from the form, and the
            // columns are nullable.
            'place' => $this->input('place') === '' ? null : $this->input('place'),
            'note' => $this->input('note') === '' ? null : $this->input('note'),
            'starts_at' => $this->input('starts_at') === '' ? null : $this->input('starts_at'),
            'ends_at' => $this->input('ends_at') === '' ? null : $this->input('ends_at'),
            'duration_minutes' => $this->input('duration_minutes') === '' ? null : $this->input('duration_minutes'),

            // An empty estimate means "no estimate", not "it is free" —
            // the two read very differently on the budget page.
            'estimated_cost' => $this->input('estimated_cost') === '' ? null : $this->input('estimated_cost'),
        ]);
    }

    /**
     * The fields that make up the stop.
     *
     * @return array<string, mixed>
     */
    public function stopData(): array
    {
        return $this->safe()->except(['_method']);
    }
}
