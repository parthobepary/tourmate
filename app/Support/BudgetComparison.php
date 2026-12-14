<?php

namespace App\Support;

use App\Models\BudgetEstimate;
use App\Models\TripExpense;
use Illuminate\Support\Collection;

/**
 * A trip's budget: what the group expects to spend, next to what it
 * actually spent.
 *
 * The two are never merged. The estimates are the plan and the expenses
 * are the record, and the whole value of showing them side by side
 * disappears the moment one overwrites the other.
 *
 * An estimate may be for the whole group or for one person. A per-person
 * figure is scaled up by the number of people on the trip before it is
 * compared with a group total — comparing one person's estimate with the
 * group's spending would always look like a huge overspend.
 */
final class BudgetComparison
{
    /**
     * @param  list<BudgetEstimate>  $estimates
     * @param  list<TripExpense>  $expenses
     */
    private function __construct(
        private readonly array $estimates,
        private readonly array $expenses,
        private readonly string $currency,
        private readonly int $groupSize,
    ) {}

    /**
     * Compare the trip's estimates with its recorded spending.
     *
     * @param  Collection<int, BudgetEstimate>  $estimates
     * @param  Collection<int, TripExpense>  $expenses
     */
    public static function make(
        Collection $estimates,
        Collection $expenses,
        string $currency = Money::DEFAULT_CURRENCY,
        int $groupSize = 1,
    ): self {
        return new self(
            $estimates->values()->all(),
            $expenses->values()->all(),
            $currency,
            max(1, $groupSize),
        );
    }

    /**
     * The categories the comparison covers.
     *
     * Every category the expenses use, so a heading with spending but no
     * estimate still shows up — an unplanned cost is exactly what the
     * budget page exists to reveal.
     *
     * @return list<string>
     */
    public function categories(): array
    {
        $categories = [];

        foreach ($this->estimates as $estimate) {
            $categories[$estimate->category] = true;
        }

        foreach ($this->expenses as $expense) {
            $categories[$expense->category] = true;
        }

        // The full list, so an empty heading is visible too rather than
        // only the ones that have something in them.
        return array_values(array_unique(array_merge(
            TripExpense::CATEGORIES,
            array_keys($categories),
        )));
    }

    /**
     * The comparison, one row per category.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(): array
    {
        $estimates = [];

        foreach ($this->estimates as $estimate) {
            $estimates[$estimate->category] = $estimate;
        }

        $actual = [];

        foreach ($this->expenses as $expense) {
            $actual[$expense->category] = ($actual[$expense->category] ?? 0) + (int) $expense->amount;
        }

        return array_map(function (string $category) use ($estimates, $actual): array {
            $estimate = $estimates[$category] ?? null;

            $planned = $estimate ? $this->plannedAmount($estimate) : 0;

            $spent = $actual[$category] ?? 0;

            // The difference is planned minus spent. A positive number
            // means there is money left; a negative one means the trip
            // has gone over.
            $difference = $planned - $spent;

            return [
                'category' => $category,
                'planned' => $planned,
                'planned_display' => Money::display($planned, $this->currency),
                'spent' => $spent,
                'spent_display' => Money::display($spent, $this->currency),
                'difference' => $difference,
                'difference_display' => Money::display($difference, $this->currency),
                'is_over' => $difference < 0,
                'has_estimate' => $estimate !== null,
                'is_per_person' => $estimate?->is_per_person ?? false,
                'note' => $estimate?->note,
            ];
        }, $this->categories());
    }

    /**
     * The whole trip's planned figure.
     */
    public function plannedTotal(): int
    {
        return array_sum(array_map(
            fn (array $row): int => $row['planned'],
            $this->rows(),
        ));
    }

    /**
     * The whole trip's recorded spending.
     */
    public function spentTotal(): int
    {
        return array_sum(array_map(
            fn (array $row): int => $row['spent'],
            $this->rows(),
        ));
    }

    /**
     * The planned figure left over, or the overspend.
     */
    public function differenceTotal(): int
    {
        return $this->plannedTotal() - $this->spentTotal();
    }

    /**
     * The whole comparison, ready to be shown.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $planned = $this->plannedTotal();
        $spent = $this->spentTotal();
        $difference = $planned - $spent;

        return [
            'rows' => $this->rows(),
            'planned_total' => $planned,
            'planned_total_display' => Money::display($planned, $this->currency),
            'spent_total' => $spent,
            'spent_total_display' => Money::display($spent, $this->currency),
            'difference_total' => $difference,
            'difference_total_display' => Money::display($difference, $this->currency),
            'is_over' => $difference < 0,
            'currency' => $this->currency,
        ];
    }

    /**
     * An estimate as a group figure.
     *
     * A per-person estimate is scaled up by the size of the group, so it
     * can be compared with the group's spending. An estimate that is
     * already for the group is left alone.
     */
    private function plannedAmount(BudgetEstimate $estimate): int
    {
        $amount = (int) $estimate->estimated_amount;

        if ($estimate->is_per_person) {
            return $amount * $this->groupSize;
        }

        return $amount;
    }
}
