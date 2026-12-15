<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\MobileNumber;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Put the phone into its stored form before it is checked.
     */
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone)) {
            $this->merge(['phone' => PhoneNumber::normalize($phone) ?? $phone]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'bio' => ['nullable', 'string', 'max:1000'],
            // The phone can be used to log in, so two people cannot have
            // the same one. A number saved before this rule is left
            // alone until the person changes it.
            'phone' => $this->input('phone') === $this->user()->phone
                ? ['nullable', 'string', 'max:32']
                : [
                    'bail', 'nullable', 'string', 'max:32', new MobileNumber,
                    Rule::unique(User::class)->ignore($this->user()->id),
                ],
            'gender' => ['nullable', Rule::in(User::GENDERS)],
            'city' => ['nullable', 'string', 'max:120'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],

            // The travel preferences. The style and the pace come from a
            // fixed list, so a browser cannot invent one. The budget is
            // a range, in the minor units of the currency, the same as
            // everywhere else in the project.
            'travel_style' => ['nullable', Rule::in(User::TRAVEL_STYLES)],
            'pace' => ['nullable', Rule::in(User::PACES)],
            'budget_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'budget_max' => ['nullable', 'integer', 'min:0', 'max:100000000', 'gte:budget_min'],
            // Whether the person may be found by other travellers.
            'discoverable' => ['nullable', 'boolean'],

            // The interests are a list of short labels. The client sends
            // them as one comma-separated string, because a repeater for
            // a handful of words is more trouble than it is worth.
            'interests' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * The interests the person named, ready to be stored.
     *
     * The string is split on commas, each piece is trimmed, the blanks
     * are dropped and the duplicates go — so "hiking, hiking, , photo"
     * is two interests, not four.
     *
     * @return list<string>
     */
    public function interestList(): array
    {
        $raw = (string) ($this->input('interests') ?? '');

        $parts = array_map(
            fn (string $part): string => trim($part),
            explode(',', $raw),
        );

        $parts = array_filter($parts, fn (string $part): bool => $part !== '');

        // A label is short. Anything longer is a paragraph somebody
        // pasted in, and it is not an interest.
        $parts = array_filter($parts, fn (string $part): bool => mb_strlen($part) <= 40);

        return array_values(array_unique($parts));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.max' => 'The avatar must be 2MB or smaller.',
            'avatar.mimes' => 'The avatar must be a JPG, PNG or WebP image.',
        ];
    }
}
