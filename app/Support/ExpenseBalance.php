<?php

namespace App\Support;

use App\Models\TripContribution;
use App\Models\TripExpense;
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
 *
 * A group may put money into a common fund as well as paying for things
 * directly, so there are two ways to be in credit:
 *
 *     net = what they paid out of pocket
 *         + what they put into the fund
 *         − their share of everything the trip spent
 *
 * An expense marked `paid_from_fund` came out of the pot rather than
 * out of anybody's pocket, so it adds to nobody's credit — the credit
 * was recorded when the money was handed over. Getting that wrong is
 * what makes a common fund look like one person bankrolling the whole
 * trip.
 */
final class ExpenseBalance
{
    /**
     * @param  array<int, int>  $pocket  What each person paid with their own money.
     * @param  array<int, int>  $contributed  What each person put into the fund.
     * @param  array<int, int>  $share  What each person owes.
     * @param  int  $spent  Everything the trip spent, from whatever source.
     * @param  int  $fromFund  The part of that which came out of the fund.
     */
    private function __construct(
        private readonly array $pocket,
        private readonly array $contributed,
        private readonly array $share,
        private readonly int $spent,
        private readonly int $fromFund,
        private readonly string $currency,
    ) {}

    /**
     * Work out the balance from a trip's expenses and its fund.
     *
     * The contributions are optional: a trip that keeps no common fund
     * behaves exactly as it did before there was one.
     *
     * @param  Collection<int, TripExpense>  $expenses
     * @param  Collection<int, TripContribution>|null  $contributions
     */
    public static function fromExpenses(
        Collection $expenses,
        string $currency = Money::DEFAULT_CURRENCY,
        ?Collection $contributions = null,
    ): self {
        $pocket = [];
        $share = [];
        $spent = 0;
        $fromFund = 0;

        foreach ($expenses as $expense) {
            $amount = (int) $expense->amount;

            $spent += $amount;

            if ($expense->paid_from_fund) {
                // The group's own money paid for this. Nobody is owed
                // for it, because everybody was credited when they put
                // their money in.
                $fromFund += $amount;
            } else {
                $payer = (int) $expense->user_id;
                $pocket[$payer] = ($pocket[$payer] ?? 0) + $amount;
            }

            foreach ($expense->participants as $participant) {
                $user = (int) $participant->user_id;
                $share[$user] = ($share[$user] ?? 0) + (int) $participant->share;
            }
        }

        $contributed = [];

        foreach ($contributions ?? collect() as $contribution) {
            $user = (int) $contribution->user_id;
            $contributed[$user] = ($contributed[$user] ?? 0) + (int) $contribution->amount;
        }

        // Somebody who paid but owes nothing, somebody who owes but paid
        // nothing, and somebody who only ever put money into the fund
        // all have to appear. Without this they fall out of the map and
        // their balance silently vanishes.
        foreach ([$pocket, $contributed, $share] as $ledger) {
            foreach (array_keys($ledger) as $user) {
                $pocket[$user] ??= 0;
                $contributed[$user] ??= 0;
                $share[$user] ??= 0;
            }
        }

        return new self($pocket, $contributed, $share, $spent, $fromFund, $currency);
    }

    /**
     * The balance for each person: what they put in, what they owe, and
     * the difference.
     *
     * A positive net means they are owed money; a negative net means
     * they owe money.
     *
     * `pay` is everything they put in — pocket and fund together —
     * because that is what the net is measured against. The two parts
     * are kept beside it for a page that wants to show where the money
     * came from.
     *
     * @return array<int, array{pay: int, pocket: int, contributed: int, share: int, net: int}>
     */
    public function balances(): array
    {
        $balances = [];

        foreach ($this->share as $user => $share) {
            $pocket = $this->pocket[$user] ?? 0;
            $contributed = $this->contributed[$user] ?? 0;

            $balances[$user] = [
                'pay' => $pocket + $contributed,
                'pocket' => $pocket,
                'contributed' => $contributed,
                'share' => $share,
                'net' => $pocket + $contributed - $share,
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
     * Everything the trip has spent, whoever's money paid for it.
     */
    public function total(): int
    {
        return $this->spent;
    }

    /**
     * Everything the group has put into the common fund.
     */
    public function collected(): int
    {
        return array_sum($this->contributed);
    }

    /**
     * The part of the spending that came out of the fund.
     */
    public function spentFromFund(): int
    {
        return $this->fromFund;
    }

    /**
     * What should still be in the pot.
     *
     * It can go negative, and that is worth seeing: it means the group
     * has spent more out of the fund than it ever put in, which is a
     * book to fix rather than a number to hide.
     */
    public function inHand(): int
    {
        return $this->collected() - $this->fromFund;
    }

    /**
     * The currency the balance is in.
     */
    public function currency(): string
    {
        return $this->currency;
    }
}
