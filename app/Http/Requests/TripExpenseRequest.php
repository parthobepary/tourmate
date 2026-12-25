<?php

namespace App\Http\Requests;

use App\Models\TourPlan;
use App\Models\TripExpense;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The form for adding an expense to a trip.
 */
class TripExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The trip's own policy decides who may add an expense. This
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
            // The amount arrives in major units from the form and is
            // turned into minor units in prepareForValidation(), so the
            // value that reaches the database is an integer.
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'category' => ['required', Rule::in(TripExpense::CATEGORIES)],
            // Whether the group's own pot paid for this, rather than
            // the person recording it. It decides whether anybody is
            // owed for the expense at all.
            'paid_from_fund' => ['boolean'],
            'spent_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'receipt' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
                'dimensions:max_width=6000,max_height=6000',
            ],
            // The people the expense is split between. The server checks
            // that they are actually on the trip.
            'participants' => ['required', 'array', 'min:1', 'max:30'],
            'participants.*' => ['integer', Rule::exists('users', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter what was spent.',
            'amount.min' => 'The amount must be more than zero.',
            'participants.required' => 'Choose at least one person to split this between.',
            'participants.min' => 'Choose at least one person to split this between.',
            'spent_on.required' => 'Choose the date the money was spent.',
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

            // The form posts as FormData because of the receipt, so a
            // checkbox arrives as a string. boolean() reads "1", "true"
            // and "on" alike, and a missing box as false.
            'paid_from_fund' => $this->boolean('paid_from_fund'),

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
     * The fields that make up the expense.
     *
     * @return array<string, mixed>
     */
    public function expenseData(): array
    {
        return $this->safe()->except([
            'receipt',
            'participants',
            '_method',
        ]);
    }
}
