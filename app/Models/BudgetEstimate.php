<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What the group thinks a trip will cost, per budget heading.
 *
 * An estimate is not an expense. The trip's real spending lives in
 * `trip_expenses` and is never touched by this model — the two are
 * compared on the budget page, not merged. That is the whole point:
 * a plan that rewrites itself from the receipts is no longer a plan.
 */
#[Fillable([
    'tour_plan_id',
    'category',
    'estimated_amount',
    'is_per_person',
    'note',
])]
class BudgetEstimate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_amount' => 'integer',
            'is_per_person' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The estimate as it should be shown.
     */
    public function amountDisplay(string $currency = Money::DEFAULT_CURRENCY): string
    {
        return Money::display($this->estimated_amount, $currency);
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(string $currency = Money::DEFAULT_CURRENCY): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'estimated_amount' => $this->estimated_amount,
            'estimated_amount_display' => $this->amountDisplay($currency),
            'is_per_person' => $this->is_per_person,
            'note' => $this->note,
        ];
    }
}
