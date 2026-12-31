<?php

namespace App\Http\Controllers;

use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A person's wallet.
 *
 * The app does not take the money itself: somebody sends it by mobile
 * banking, writes down the transaction ID, and a moderator adds it
 * once the payment is found.
 */
class WalletController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Wallet/Index', [
            'balance' => WalletTransaction::balanceOf($request->user()->id),
            'transactions' => WalletTransaction::query()
                ->where('user_id', $request->user()->id)
                ->latest('id')
                ->paginate(20)
                ->through(fn (WalletTransaction $transaction): array => $transaction->toListArray()),
            'methods' => self::methods(),
            'min' => config('site.wallet.min_topup'),
            'max' => config('site.wallet.max_topup'),
        ]);
    }

    /**
     * Only the balance, for the menu.
     */
    public function balance(Request $request): JsonResponse
    {
        return response()->json(['balance' => WalletTransaction::balanceOf($request->user()->id)]);
    }

    /**
     * Tell us about a payment that was sent.
     */
    public function topUp(Request $request): RedirectResponse
    {
        $request->merge(['reference' => strtoupper(trim((string) $request->input('reference')))]);

        $validated = $request->validate([
            'method' => ['required', 'string', Rule::in(array_keys(self::methods()))],
            'amount' => ['required', 'integer', 'min:'.config('site.wallet.min_topup'), 'max:'.config('site.wallet.max_topup')],
            'sender' => ['required', 'string', 'max:40'],
            'reference' => [
                'required', 'string', 'min:6', 'max:60', 'alpha_num:ascii',
                // One payment is added once, whoever claims it.
                Rule::unique('wallet_transactions', 'reference')
                    ->where('method', $request->input('method'))
                    ->whereNot('status', WalletTransaction::STATUS_REJECTED),
            ],
        ], [
            'reference.unique' => 'This transaction ID has already been used.',
        ]);

        WalletTransaction::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'type' => WalletTransaction::TYPE_TOPUP,
            'amount' => Money::toMinor($validated['amount']),
            'status' => WalletTransaction::STATUS_PENDING,
        ]);

        return back()->with('success', 'Thank you. The money will be in your wallet once we have checked the payment.');
    }

    /**
     * The ways to pay that have a number set.
     *
     * @return array<string, array{label: string, number: string}>
     */
    private static function methods(): array
    {
        return array_filter(config('site.wallet.methods'), fn (array $method): bool => filled($method['number']));
    }
}
