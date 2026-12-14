<?php

namespace App\Http\Requests;

use App\Models\PostReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The form for reporting a post, a comment or a person.
 */
class PostReportRequest extends FormRequest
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
            'reason' => ['required', 'string', Rule::in(PostReport::REASONS)],
            'note' => ['nullable', 'string', 'max:1000'],

            // Exactly one of these names what is being reported.
            'travel_post_id' => ['nullable', 'integer', Rule::exists('travel_posts', 'id')],
            'post_comment_id' => ['nullable', 'integer', Rule::exists('post_comments', 'id')],
            'reported_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'tour_plan_id' => ['nullable', 'integer', Rule::exists('tour_plans', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.in' => 'Pick a reason for the report.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'note' => $this->input('note') === '' ? null : $this->input('note'),
            'travel_post_id' => $this->input('travel_post_id') === '' ? null : $this->input('travel_post_id'),
            'post_comment_id' => $this->input('post_comment_id') === '' ? null : $this->input('post_comment_id'),
            'reported_user_id' => $this->input('reported_user_id') === '' ? null : $this->input('reported_user_id'),
            'tour_plan_id' => $this->input('tour_plan_id') === '' ? null : $this->input('tour_plan_id'),
        ]);
    }

    /**
     * Whether the report names something to report.
     */
    public function hasSubject(): bool
    {
        return filled($this->input('travel_post_id'))
            || filled($this->input('post_comment_id'))
            || filled($this->input('reported_user_id'))
            || filled($this->input('tour_plan_id'));
    }
}
