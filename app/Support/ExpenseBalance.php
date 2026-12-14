<?php

namespace App\Support;

use App\Models\TripExpense;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What each member of a trip owes, and who should pay whom.
 *
 * The arithmetic is all integer arithmetic on minor units, and it is
 * driven from the *stored shares* rather than recomputed from the
 * amount. That matters: the shares are the record of what each person
 * was actually charged, so a balance stays correct even if the split
 * rules change later.
 *
 * The invariant that makes it work: for every expense, the sum of its
 * shares equals its amount exactly. `TripExpense::saveShares()` is what
 * guarantees that, and the tests pin it.
 */
final class ExpenseBalance
{
    /**
     * @param  array<int, int>  $paid  What each person paid out.
     * @param  array<int, int>  $share  What each person owes.
     */
    private function __construct(
        private readonly array $paid,
        private readonly array $share,
        private readonly string $currency,
    ) {
    }

    /**
     * Work out the balance from a trip's expenses.
     *
     * @param  Collection<int, TripExpense>  $expenses
     */
    public static function fromExpenses(Collection $expenses, string $currency = Money::DEFAULT_CURRENCY): self
    {
        $paid = [];
        $share = [];

        foreach ($expenses as $expense) {
            $payer = (int) $expense->user_id;
            $paid[$payer] = ($paid[$payer] ?? 0) + (int) $expense->amount;

            foreach ($expense->participants as $participant) {
                $user = (int) $participant->user_id;
                $share[$user] = ($share[$user] ?? 0) + (int) $participant->share;
            }
        }

        // A person who paid but owes nothing, and a person who owes but
        // paid nothing, both have to appear. Without this they would
        // fall out of the map and their balance would silently vanish.
        foreach (array_keys($paid) as $user) {
            $share[$user] ??= 0;
        }

        foreach (array_keys($share) as $user) {
            $paid[$user] ??= 0;
        }

        return new self($paid, $share, $currency);
    }

    /**
     * The balance for each person: what they paid, what they owe, and
     * the difference.
     *
     * A positive net means they are owed money; a negative net means
     * they owe money.
     *
     * @return array<int, array{pay: int, share: int, net: int}>
     */
    public function balances(): array
    {
        $balances = [];

        foreach ($this->share as $user => $share) {
            $paid = $this->paid[$user] ?? 0;

            $balances[$user] = [
                'pay' => $paid,
                'share' => $share,
                'net' => $paid - $share,
            ];
        }

        return $balances;
    }

    /**
     * The people who owe money and the people who are owed money.
     *
     * @return array{debtors: array<int, int>, creditors: array<int, int>}
     */
    public function sides(): array
    {
        $debtors = [];
        $creditors = [];

        foreach ($this->balances() as $user => $balance) {
            if ($balance['net'] < 0) {
                $debtors[$user] = -$balance['net'];
            } elseif ($balance['net'] > 0) {
                $creditors[$user] = $balance['net'];
            }
        }

        return ['debtors' => $debtors, 'creditors' => $creditors];
    }

    /**
     * The smallest set of transfers that settles the balances.
     *
     * Greedy: the biggest debtor pays the biggest creditor, over and
     * over, until the money runs out. That produces at most
     * `min(debtors, creditors)` transfers, which is fewer than any
     * arrangement that moves money between intermediate people.
     *
     * The result is informational — nothing is paid here, and there is
     * no payment integration in this project.
     *
     * @return list<array{from: int, to: int, amount: int}>
     */
    public function settlements(): array
    {
        $sides = $this->sides();

        $debtors = $sides['debtors'];
        $creditors = $sides['creditors'];

        arsort($debtors);
        arsort($creditors);

        // Both lists are walked with a pointer, so the loop is bounded
        // by the number of people, not by the number of transfers.
        $debtorIds = array_keys($debtors);
        $creditorIds = array_keys($creditors);

        $settlements = [];
        $di = 0;
        $ci = 0;

        while ($di < count($debtorIds) && $ci < count($creditorIds)) {
            $debtor = $debtorIds[$di];
            $creditor = $creditorIds[$ci];

            // The smaller of the two decides how much moves.
            $amount = min($debtors[$debtor], $creditors[$creditor]);

            if ($amount > 0) {
                $settlements[] = [
                    'from' => $debtor,
                    'to' => $creditor,
                    'amount' => $amount,
                ];
            }

            $debtors[$debtor] -= $amount;
            $creditors[$creditor] -= $amount;

            if ($debtors[$debtor] === 0) {
                $di++;
            }

            if ($creditors[$creditor] === 0) {
                $ci++;
            }
        }

        return $settlements;
    }

    /**
     * The total spent across the expenses.
     */
    public function total(): int
    {
        return array_sum($this->paid);
    }

    /**
     * The currency the balance is in.
     */
    public function currency(): string
    {
        return $this->currency;
    }
}
