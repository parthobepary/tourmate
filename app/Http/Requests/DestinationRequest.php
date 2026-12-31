<?php

namespace App\Http\Requests;

use App\Models\Destination;
use App\Support\Districts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The form for adding or changing a destination. An account is not
 * needed to add one; without it the person leaves a name and an email.
 */
class DestinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $guest = $this->user() === null;

        return [
            'contributor_name' => [Rule::requiredIf($guest), 'nullable', 'string', 'max:120'],
            'contributor_email' => [Rule::requiredIf($guest), 'nullable', 'email', 'max:200'],
            'name' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', Rule::in(array_keys(Destination::CATEGORIES))],
            'district' => ['required', 'string', Rule::in(Districts::keys())],
            'upazila' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:250'],
            'map_url' => ['nullable', 'url:http,https', 'max:1000'],
            'video_url' => ['nullable', 'url:http,https', 'max:250', 'regex:~(youtube\.com|youtu\.be)/~'],
            'body' => ['required', 'string', 'min:50', 'max:20000'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video_url.regex' => 'Use a link to a YouTube video.',
            'body.min' => 'Write a little more, so it helps somebody who has never been.',
        ];
    }

    /**
     * The columns that come straight from the form.
     *
     * @return array<string, mixed>
     */
    public function destinationData(): array
    {
        return $this->safe()->only([
            'name', 'category', 'district', 'upazila', 'address', 'map_url', 'video_url', 'body',
        ]);
    }
}
