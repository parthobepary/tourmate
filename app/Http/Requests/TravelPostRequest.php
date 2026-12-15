<?php

namespace App\Http\Requests;

use App\Models\TravelPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The form for writing or changing a travel post.
 */
class TravelPostRequest extends FormRequest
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
            // A post may have text, photos, or both — but it has to have
            // something, or it is an empty card in the feed.
            'body' => ['nullable', 'string', 'max:5000'],
            'destination' => ['nullable', 'string', 'max:200'],
            'traveled_on' => ['nullable', 'date', 'before_or_equal:today'],
            'visibility' => ['required', 'string', Rule::in(TravelPost::VISIBILITIES)],
            'tour_plan_id' => ['nullable', 'integer', Rule::exists('tour_plans', 'id')],

            // The ids of the saved photos the person took off. Anything
            // not named here stays where it is.
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],

            'photos' => ['nullable', 'array', 'max:9'],
            'photos.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                // A file-size cap alone does not bound memory: a 2MB
                // JPEG can still be 6000x4000 and decode to ~100MB.
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'visibility.in' => 'Pick who may see this post.',
            'traveled_on.before_or_equal' => 'A post cannot be dated in the future.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'body' => $this->input('body') === '' ? null : $this->input('body'),
            'destination' => $this->input('destination') === '' ? null : $this->input('destination'),
            'traveled_on' => $this->input('traveled_on') === '' ? null : $this->input('traveled_on'),
            'tour_plan_id' => $this->input('tour_plan_id') === '' ? null : $this->input('tour_plan_id'),
        ]);
    }

    /**
     * The fields that make up the post.
     *
     * The photos are files, not columns, so they are kept out of here.
     *
     * @return array<string, mixed>
     */
    public function postData(): array
    {
        return $this->safe()->except(['_method', 'photos', 'remove_photos']);
    }

    /**
     * Whether the post has anything in it at all.
     */
    public function hasContent(): bool
    {
        return filled($this->input('body')) || $this->hasFile('photos');
    }
}
