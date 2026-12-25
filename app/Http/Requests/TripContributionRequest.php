<?php

namespace App\Http\Requests;

use App\Models\TourPlan;
use App\Models\TripContribution;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The form for recording money put into a trip's common fund.
 */
class TripContributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The trip's own policy decides who may keep the book. This
        // request only checks that somebody is signed in.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Whose money it is. The controller checks the id against
            // the people actually on the trip — a stranger cannot be
            // credited into a fund they are not part of.
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            // The amount arrives in major units from the form and is
            // turned into minor units in prepareForValidation(), so the
            // value that reaches the database is an integer.
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'method' => ['required', Rule::in(TripContribution::METHODS)],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Choose who put the money in.',
            'amount.required' => 'Enter how much was put in.',
            'amount.min' => 'The amount must be more than zero.',
            'paid_on.required' => 'Choose the date the money was handed over.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // The form sends a decimal amount; the database stores an
            // integer count of the minor unit.
            'amount' => Money::toMinor(
                (float) $this->input('amount', 0),
                $this->tripCurrency()
            ),

            // Blank inputs arrive as empty strings from the form.
            'note' => $this->input('note') === '' ? null : $this->input('note'),
        ]);
    }

    /**
     * The trip's own currency, which the amount is converted into.
     */
    private function tripCurrency(): string
    {
        $tour = $this->route('tour');

        if ($tour instanceof TourPlan) {
            return $tour->currency ?: Money::DEFAULT_CURRENCY;
        }

        return Money::DEFAULT_CURRENCY;
    }

    /**
     * The fields that make up the contribution.
     *
     * @return array<string, mixed>
     */
    public function contributionData(): array
    {
        return $this->safe()->except(['_method']);
    }
}
