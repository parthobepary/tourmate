<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InterestRequest extends FormRequest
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
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.max' => 'Your message cannot be longer than 1000 characters.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // An empty textarea arrives as an empty string; the column is
        // nullable, so send it through as null.
        $this->merge([
            'message' => $this->input('message') === '' ? null : $this->input('message'),
        ]);
    }
}
