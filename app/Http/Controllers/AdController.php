<?php

namespace App\Http\Controllers;

use App\Actions\StoreImage;
use App\Models\Ad;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Paying for an ad out of the wallet.
 *
 * The price is taken when the ad is sent in and given back in full if
 * a moderator turns it down. Its days start when it is approved.
 *
 * The addresses say "promotions", because ad blockers stop anything with
 * "ads" in its path.
 */
class AdController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Promotions/Index', [
            'ads' => Ad::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->get()
                ->map(fn (Ad $ad): array => $ad->toOwnerArray())
                ->all(),
            'balance' => WalletTransaction::balanceOf($request->user()->id),
            'price_per_day' => config('site.ads.price_per_day'),
            'days' => config('site.ads.days'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'link' => ['required', 'url:http,https', 'max:500'],
            'days' => ['required', 'integer', Rule::in(config('site.ads.days'))],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ]);

        $user = $request->user();
        $price = config('site.ads.price_per_day') * (int) $validated['days'];

        $this->requireBalance($user->id, $price);

        $storeImage = new StoreImage(1200, 400, 'promotions');
        $image = $storeImage($request->file('image'));

        try {
            DB::transaction(function () use ($user, $validated, $price, $image): void {
                // Spending is done one at a time for each person, so the
                // same balance cannot pay for two ads.
                User::query()->lockForUpdate()->findOrFail($user->id);

                $this->requireBalance($user->id, $price);

                $ad = Ad::query()->create([
                    'user_id' => $user->id,
                    'title' => $validated['title'],
                    'link' => $validated['link'],
                    'days' => $validated['days'],
                    'image' => $image,
                    'price' => $price,
                    'status' => Ad::STATUS_PENDING,
                ]);

                WalletTransaction::query()->create([
                    'user_id' => $user->id,
                    'type' => WalletTransaction::TYPE_AD,
                    'amount' => -$price,
                    'status' => WalletTransaction::STATUS_APPROVED,
                    'ad_id' => $ad->id,
                ]);
            });
        } catch (\Throwable $throwable) {
            $storeImage->delete($image);

            throw $throwable;
        }

        return back()->with('success', 'Your ad has been sent. Its days start when a moderator approves it.');
    }

    private function requireBalance(int $userId, int $price): void
    {
        if (WalletTransaction::balanceOf($userId) < $price) {
            throw ValidationException::withMessages([
                'days' => 'There is not enough money in your wallet for this.',
            ]);
        }
    }
}
