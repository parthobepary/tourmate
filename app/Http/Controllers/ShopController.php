<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The shop. An order is paid for in cash when it arrives, so no money
 * is taken here.
 */
class ShopController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Shop/Index', [
            'products' => Product::query()
                ->where('is_active', true)
                ->latest()
                ->paginate(12)
                ->through(fn (Product $product): array => $product->toCardArray()),
        ]);
    }

    public function show(Request $request, Product $product): Response
    {
        abort_unless($product->is_active || $request->user()?->isModerator(), 404);

        return Inertia::render('Shop/Show', [
            'product' => $product->toCardArray(),
            'buyer' => $request->user()?->only(['name', 'phone']),
        ]);
    }

    public function order(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'between:1,20'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $product, $validated): void {
            // Locked, so two people cannot both buy the last one.
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if (! $product->is_active || $product->stock < $validated['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => $product->stock > 0 && $product->is_active
                        ? 'Only '.$product->stock.' left.'
                        : 'This is out of stock.',
                ]);
            }

            $product->decrement('stock', $validated['quantity']);

            ProductOrder::query()->create([
                ...$validated,
                'user_id' => $request->user()->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'total' => $product->price * $validated['quantity'],
                'status' => ProductOrder::STATUS_PENDING,
            ]);
        });

        return redirect()->route('shop.orders')->with('success', 'Your order is in. We will call you to confirm it.');
    }

    public function orders(Request $request): Response
    {
        return Inertia::render('Shop/Orders', [
            'orders' => ProductOrder::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->paginate(20)
                ->through(fn (ProductOrder $order): array => $order->toListArray()),
        ]);
    }

    /**
     * A buyer may cancel until the order is confirmed.
     */
    public function cancel(Request $request, ProductOrder $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->status !== ProductOrder::STATUS_PENDING || ! $order->moveTo(ProductOrder::STATUS_CANCELLED)) {
            return back()->with('error', 'This order can no longer be cancelled here.');
        }

        return back()->with('success', 'The order is cancelled.');
    }
}
