<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\StoreExpenseReceipt;
use App\Events\TripContentUpdated;
use App\Http\Requests\TripExpenseRequest;
use App\Models\TourPlan;
use App\Models\TripContribution;
use App\Models\TripExpense;
use App\Models\User;
use App\Support\ExpenseBalance;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A trip's shared money.
 *
 * Who may see and change an expense is the trip's own business: the
 * people who are on the trip. `TourPlanPolicy::participate` is the gate
 * — the same one that opens the checklist and the task board — because
 * an expense is group execution, not trip content.
 */
class TripExpenseController extends Controller
{
    /**
     * The trip's expense page: the list, the balances and the
     * settlements.
     */
    public function index(Request $request, TourPlan $tour): Response
    {
        $this->authorize('participate', $tour);

        $currency = $tour->currency ?: Money::DEFAULT_CURRENCY;

        $filters = $this->filters($request);

        $expenses = TripExpense::query()
            ->where('tour_plan_id', $tour->id)
            ->with(['payer:id,uuid,name,avatar', 'participants.user:id,uuid,name,avatar'])
            ->when($filters['category'] !== null, fn ($query) => $query->where('category', $filters['category']))
            ->when($filters['payer'] !== null, fn ($query) => $query->where('user_id', $filters['payer']))
            ->when($filters['member'] !== null, fn ($query) => $query->whereHas(
                'participants',
                fn ($participants) => $participants->where('user_id', $filters['member'])
            ))
            ->when($filters['from'] !== null, fn ($query) => $query->where('spent_on', '>=', $filters['from']))
            ->when($filters['to'] !== null, fn ($query) => $query->where('spent_on', '<=', $filters['to']))
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        // The rows go out through the model's own array, so the page and
        // the broadcast send exactly the same shape. The paginator's
        // meta is kept — the page needs it for the page links.
        $expenses->setCollection(
            $expenses->getCollection()->map(
                fn (TripExpense $expense): array => $expense->toListArray()
            )
        );

        // The balance is computed over **every** expense on the trip, not
        // the filtered page. A balance that only counted what happened to
        // be on screen would be wrong — the filters are a view, not a
        // different trip.
        $all = TripExpense::query()
            ->where('tour_plan_id', $tour->id)
            ->with('participants')
            ->get();

        // The fund is the other half of the book, and like the balances
        // it is read whole: what the group put in does not change
        // because the expense list is filtered.
        $contributions = TripContribution::query()
            ->where('tour_plan_id', $tour->id)
            ->with(['contributor:id,uuid,name,avatar', 'recorder:id,uuid,name,avatar'])
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->get();

        $balance = ExpenseBalance::fromExpenses($all, $currency, $contributions);

        $members = $this->members($tour);

        return Inertia::render('TripExpenses/Index', [
            'tour' => [
                'id' => $tour->id,
                'slug' => $tour->slug,
                'title' => $tour->title,
                'destination' => $tour->destination,
                'currency' => $currency,
            ],
            'expenses' => $expenses,
            'balances' => $this->balances($balance, $members, $currency),
            'settlements' => $this->settlements($balance, $members, $currency),
            'totals' => [
                'total' => $balance->total(),
                'total_display' => Money::display($balance->total(), $currency),
                'currency' => $currency,
            ],
            'spending' => $this->spendingByCategory($all, $currency),
            'fund' => [
                'collected' => $balance->collected(),
                'collected_display' => Money::display($balance->collected(), $currency),
                'spent_from_fund' => $balance->spentFromFund(),
                'spent_from_fund_display' => Money::display($balance->spentFromFund(), $currency),
                'in_hand' => $balance->inHand(),
                'in_hand_display' => Money::display($balance->inHand(), $currency),
                'is_overdrawn' => $balance->inHand() < 0,
            ],
            'contributions' => $contributions->map(
                fn (TripContribution $contribution): array => $contribution->toListArray()
            )->all(),
            'methods' => TripContribution::METHODS,
            'categories' => TripExpense::CATEGORIES,
            'members' => $members->map(fn (User $member): array => [
                ...$member->toSummaryArray(),
                'city' => $member->city,
            ])->all(),
            'filters' => $filters,
            'currencies' => Money::currencies(),
        ]);
    }

    /**
     * Add an expense to the trip.
     */
    public function store(
        TripExpenseRequest $request,
        TourPlan $tour,
        StoreExpenseReceipt $storeReceipt,
    ): RedirectResponse {
        $this->authorize('participate', $tour);

        $data = $request->expenseData();

        $participants = $this->validParticipants($tour, $request->input('participants', []));

        if ($participants === []) {
            return back()->with('error', 'Choose at least one person on the trip to split this between.');
        }

        if ($request->hasFile('receipt')) {
            $data = [...$data, ...$storeReceipt($request->file('receipt'))];
        }

        // The expense and its shares have to land together. A split that
        // did not match its amount would quietly corrupt every balance
        // on the trip, so the two are written in one transaction.
        DB::transaction(function () use ($tour, $request, $data, $participants): void {
            $expense = TripExpense::query()->create([
                ...$data,
                'tour_plan_id' => $tour->id,
                'user_id' => $request->user()->id,
                'currency' => $tour->currency ?: Money::DEFAULT_CURRENCY,
            ]);

            $expense->saveShares($participants);
        });

        $this->broadcastExpenses($tour);

        return back()->with('success', 'The expense was added.');
    }

    /**
     * Change an expense.
     */
    public function update(
        TripExpenseRequest $request,
        TourPlan $tour,
        TripExpense $expense,
        StoreExpenseReceipt $storeReceipt,
    ): RedirectResponse {
        $this->authorize('participate', $tour);

        abort_unless($expense->tour_plan_id === $tour->id, 404);

        $data = $request->expenseData();

        $participants = $this->validParticipants($tour, $request->input('participants', []));

        if ($participants === []) {
            return back()->with('error', 'Choose at least one person on the trip to split this between.');
        }

        if ($request->hasFile('receipt')) {
            $data = [...$data, ...$storeReceipt($request->file('receipt'))];
        } elseif ($request->boolean('remove_receipt')) {
            $data = ['receipt_path' => null, 'receipt_name' => null, 'receipt_size' => null];
        }

        DB::transaction(function () use ($expense, $data, $participants): void {
            $expense->update($data);

            $expense->saveShares($participants);
        });

        $this->broadcastExpenses($tour);

        return back()->with('success', 'The expense was updated.');
    }

    /**
     * Remove an expense.
     */
    public function destroy(TourPlan $tour, TripExpense $expense): RedirectResponse
    {
        $this->authorize('participate', $tour);

        abort_unless($expense->tour_plan_id === $tour->id, 404);

        $expense->delete();

        $this->broadcastExpenses($tour);

        return back()->with('success', 'The expense was removed.');
    }

    /**
     * Send somebody the receipt.
     *
     * The file is on the private disk, so it has no URL of its own. This
     * route checks who is asking and streams the file. The authorization
     * is re-checked on every download — a shared link would be a shared
     * receipt.
     */
    public function receipt(TourPlan $tour, TripExpense $expense): StreamedResponse
    {
        $this->authorize('participate', $tour);

        abort_unless($expense->tour_plan_id === $tour->id, 404);
        abort_unless($expense->hasReceipt(), 404);

        abort_unless(
            Storage::disk('private')->exists($expense->receipt_path),
            404
        );

        $name = $expense->receipt_name ?: 'receipt';

        return Storage::disk('private')->download(
            $expense->receipt_path,
            // The name is only a label on the way out. It never becomes
            // part of a path.
            Str::ascii($name).'.'.pathinfo($expense->receipt_path, PATHINFO_EXTENSION),
            ['Content-Type' => mime_content_type(Storage::disk('private')->path($expense->receipt_path)) ?: 'application/octet-stream'],
        );
    }

    /**
     * The trip's expenses as a spreadsheet.
     *
     * The export is the same data as the page, over every expense — not
     * the filtered page — so it can be used as a record.
     */
    public function export(TourPlan $tour): StreamedResponse
    {
        $this->authorize('participate', $tour);

        $currency = $tour->currency ?: Money::DEFAULT_CURRENCY;

        $expenses = TripExpense::query()
            ->where('tour_plan_id', $tour->id)
            ->with(['payer:id,uuid,name', 'participants.user:id,uuid,name'])
            ->orderBy('spent_on')
            ->get();

        $rows = [
            ['Date', 'Title', 'Category', 'Amount', 'Currency', 'Paid from', 'Paid by', 'Split between'],
        ];

        foreach ($expenses as $expense) {
            $rows[] = [
                $expense->spent_on?->toDateString(),
                $expense->title,
                $expense->category,
                Money::format($expense->amount, $currency),
                $currency,
                // Where the money came from. Without this column the
                // spreadsheet cannot tell a group's own pot from one
                // person's pocket, and the balances look unexplainable.
                $expense->paid_from_fund ? 'Group fund' : 'Own pocket',
                $expense->payer?->name,
                $expense->participants->map(
                    fn ($participant): string => $participant->user?->name.' ('.Money::format($participant->share, $currency).')'
                )->implode('; '),
            ];
        }

        // The fund follows as its own block. A record of the trip's money
        // that showed only the spending would be half a book.
        $contributions = TripContribution::query()
            ->where('tour_plan_id', $tour->id)
            ->with(['contributor:id,uuid,name', 'recorder:id,uuid,name'])
            ->orderBy('paid_on')
            ->get();

        if ($contributions->isNotEmpty()) {
            // A blank line between the two blocks. One empty field, not
            // an empty array: fputcsv() will not take a row with no
            // fields at all.
            $rows[] = [''];
            $rows[] = ['Money into the fund'];
            $rows[] = ['Date', 'Who', 'How', 'Amount', 'Currency', 'Recorded by', 'Note'];

            foreach ($contributions as $contribution) {
                $rows[] = [
                    $contribution->paid_on?->toDateString(),
                    $contribution->contributor?->name,
                    $contribution->method,
                    Money::format($contribution->amount, $currency),
                    $currency,
                    $contribution->recorder?->name,
                    $contribution->note,
                ];
            }
        }

        $handle = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            // A field with a comma or a quote in it has to be quoted, or
            // the columns shift and the spreadsheet is wrong.
            fputcsv($handle, $row);
        }

        rewind($handle);

        return response()->streamDownload(function () use ($handle): void {
            fpassthru($handle);
            fclose($handle);
        }, $tour->slug.'-expenses.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * The people the expense may be split between.
     *
     * The list comes from the browser, so the server checks every id
     * against the people who are actually on the trip. A stranger's id
     * cannot be smuggled in.
     *
     * @param  list<mixed>  $userIds
     * @return list<int>
     */
    private function validParticipants(TourPlan $tour, array $userIds): array
    {
        $wanted = collect($userIds)->map(fn (mixed $id): int => (int) $id)->unique()->values();

        if ($wanted->isEmpty()) {
            return [];
        }

        $onTrip = $tour->members()->whereIn('users.id', $wanted)->pluck('users.id')
            ->merge([$tour->user_id])
            ->merge($tour->planners()->whereIn('users.id', $wanted)->pluck('users.id'))
            ->unique()
            ->values();

        // Only the people who are genuinely on the trip keep their share.
        return $wanted->intersect($onTrip)->values()->all();
    }

    /**
     * The people who are on the trip: the owner, the co-planners and the
     * accepted travellers.
     *
     * @return Collection<int, User>
     */
    private function members(TourPlan $tour): Collection
    {
        $members = $tour->members()->get();

        $members->push($tour->user);

        foreach ($tour->planners as $planner) {
            $members->push($planner);
        }

        return $members->unique('id')->values();
    }

    /**
     * Each member's balance, ready to be shown.
     *
     * @param  Collection<int, User>  $members
     * @return list<array<string, mixed>>
     */
    private function balances(ExpenseBalance $balance, Collection $members, string $currency): array
    {
        $balances = $balance->balances();

        return $members->map(function (User $member) use ($balances, $currency): array {
            $entry = $balances[$member->id] ?? ['pay' => 0, 'pocket' => 0, 'contributed' => 0, 'share' => 0, 'net' => 0];

            return [
                'user' => [...$member->toSummaryArray(), 'city' => $member->city],
                'paid' => $entry['pay'],
                'paid_display' => Money::display($entry['pay'], $currency),
                // The two routes money comes in by, so the page can say
                // where somebody's credit came from.
                'pocket' => $entry['pocket'],
                'pocket_display' => Money::display($entry['pocket'], $currency),
                'contributed' => $entry['contributed'],
                'contributed_display' => Money::display($entry['contributed'], $currency),
                'share' => $entry['share'],
                'share_display' => Money::display($entry['share'], $currency),
                'net' => $entry['net'],
                'net_display' => Money::display($entry['net'], $currency),
                // A short word is easier to read than a signed number.
                'status' => $entry['net'] > 0 ? 'owed' : ($entry['net'] < 0 ? 'owes' : 'settled'),
            ];
        })->values()->all();
    }

    /**
     * What the trip spent under each heading.
     *
     * Like the balances, this counts **every** expense on the trip and
     * not the filtered page. Where the money went is a fact about the
     * trip; the filters are a way of looking at it.
     *
     * Only headings that were actually spent on appear. A row of zeroes
     * teaches nobody anything, and six of them bury the two that matter.
     *
     * @param  Collection<int, TripExpense>  $expenses
     * @return list<array<string, mixed>>
     */
    private function spendingByCategory(Collection $expenses, string $currency): array
    {
        $totals = [];
        $counts = [];
        $spent = 0;

        foreach ($expenses as $expense) {
            $category = (string) $expense->category;

            $totals[$category] = ($totals[$category] ?? 0) + (int) $expense->amount;
            $counts[$category] = ($counts[$category] ?? 0) + 1;
            $spent += (int) $expense->amount;
        }

        // Biggest first: the heading the group should look at is the one
        // the money actually went to.
        arsort($totals);

        return collect($totals)->map(fn (int $amount, string $category): array => [
            'category' => $category,
            'total' => $amount,
            'total_display' => Money::display($amount, $currency),
            'count' => $counts[$category],
            // The share of the trip's spending, for the bar. A trip whose
            // expenses all came to nothing would divide by zero.
            'percent' => $spent > 0 ? round($amount / $spent * 100, 1) : 0.0,
        ])->values()->all();
    }

    /**
     * The transfers that would settle the balances.
     *
     * This is a suggestion, not a payment. There is no payment
     * integration in this project, and nothing here moves money.
     *
     * @param  Collection<int, User>  $members
     * @return list<array<string, mixed>>
     */
    private function settlements(ExpenseBalance $balance, Collection $members, string $currency): array
    {
        $names = $members->keyBy('id');

        return collect($balance->settlements())->map(function (array $settlement) use ($names, $currency): array {
            $from = $names->get($settlement['from']);
            $to = $names->get($settlement['to']);

            return [
                'from' => $from?->toSummaryArray(),
                'to' => $to?->toSummaryArray(),
                'amount' => $settlement['amount'],
                'amount_display' => Money::display($settlement['amount'], $currency),
            ];
        })->all();
    }

    /**
     * The filters the expense list understands.
     *
     * @return array{category: ?string, payer: ?int, member: ?int, from: ?string, to: ?string}
     */
    private function filters(Request $request): array
    {
        return [
            'category' => in_array($request->query('category'), TripExpense::CATEGORIES, true)
                ? (string) $request->query('category')
                : null,
            'payer' => $request->query('payer') !== null && is_numeric($request->query('payer'))
                ? (int) $request->query('payer')
                : null,
            'member' => $request->query('member') !== null && is_numeric($request->query('member'))
                ? (int) $request->query('member')
                : null,
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
        ];
    }

    /**
     * A date the filters understand, or nothing.
     */
    private function date(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Tell the trip's channel that the money has changed.
     */
    private function broadcastExpenses(TourPlan $tour): void
    {
        $tour->loadMissing('expenses.participants.user');

        (new BroadcastToRoom)->handle(new TripContentUpdated(
            $tour,
            'expenses',
            $tour->expenses->map(fn (TripExpense $expense): array => $expense->toListArray())->all(),
        ));
    }
}
