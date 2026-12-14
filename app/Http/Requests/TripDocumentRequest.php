<?php

namespace App\Http\Requests;

use App\Models\TripDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The form for putting a document into a trip's vault.
 */
class TripDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The trip's own policy decides who may add a document. This
        // request only checks that somebody is signed in.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'label' => ['nullable', 'string', 'max:60'],
            'category' => ['required', Rule::in(TripDocument::CATEGORIES)],
            'file' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:10240',
                // The pixel limit only applies to an image. A PDF has
                // no dimensions, so the rule is skipped for it — the
                // size limit is still there.
                Rule::when(
                    $this->fileIsImage(),
                    ['dimensions:max_width=6000,max_height=6000'],
                    []
                ),
            ],
            // Whether the traveller has asked for this document to be
            // available offline. A sensitive document is refused this
            // by `prepareForValidation()`, so it never reaches the
            // cache by accident.
            'is_offline_enabled' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Give the document a name.',
            'category.required' => 'Say what kind of document this is.',
            'file.required' => 'Choose a file to add.',
            'file.mimes' => 'A travel document must be a photo or a PDF.',
            'file.max' => 'That file is too large. The largest document is 10 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // Blank inputs arrive as empty strings from the form.
            'label' => $this->input('label') === '' ? null : $this->input('label'),

            // **A sensitive document is never cached offline by
            // default.**
            //
            // The traveller may ask for it by name — the checkbox is
            // still theirs to tick — but the app does not turn it on
            // for them. A passport scan sitting in a phone's cache
            // long after the trip is a different risk from a passport
            // scan sitting in the vault.
            'is_offline_enabled' => $this->boolean('is_offline_enabled')
                && ! $this->isSensitiveCategory(),
        ]);
    }

    /**
     * Whether the chosen file is an image.
     *
     * The pixel limit only makes sense for an image. A PDF has no
     * dimensions, and asking for them would refuse every ticket.
     */
    private function fileIsImage(): bool
    {
        $file = $this->file('file');

        if ($file === null) {
            return false;
        }

        return in_array(
            $file->getClientMimeType(),
            ['image/jpeg', 'image/png', 'image/webp'],
            true
        );
    }

    /**
     * Whether the category chosen is one whose documents are sensitive.
     */
    private function isSensitiveCategory(): bool
    {
        return in_array(
            $this->input('category'),
            TripDocument::SENSITIVE_CATEGORIES,
            true
        );
    }

    /**
     * The fields that make up the document, apart from the file.
     *
     * @return array<string, mixed>
     */
    public function documentData(): array
    {
        return $this->safe()->except([
            'file',
            '_method',
        ]);
    }
}
