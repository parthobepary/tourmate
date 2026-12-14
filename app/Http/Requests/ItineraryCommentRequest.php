<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The form for a remark or a suggestion on the trip's plan.
 */
class ItineraryCommentRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:2000'],
            'is_suggestion' => ['nullable', 'boolean'],
            'tour_itinerary_day_id' => ['nullable', 'integer'],
            'itinerary_stop_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Write something first.',
            'body.max' => 'That is a bit long — 2000 characters is the limit.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_suggestion' => $this->boolean('is_suggestion'),
            'tour_itinerary_day_id' => $this->input('tour_itinerary_day_id') === ''
                ? null
                : $this->input('tour_itinerary_day_id'),
            'itinerary_stop_id' => $this->input('itinerary_stop_id') === ''
                ? null
                : $this->input('itinerary_stop_id'),
        ]);
    }

    /**
     * The fields that make up the comment.
     *
     * @return array<string, mixed>
     */
    public function commentData(): array
    {
        return $this->safe()->except(['_method']);
    }
}
