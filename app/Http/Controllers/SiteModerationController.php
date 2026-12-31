<?php

namespace App\Http\Controllers;

use App\Actions\KeepImage;
use App\Actions\StoreImage;
use App\Models\Ad;
use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\Destination;
use App\Models\DestinationSuggestion;
use App\Models\Product;
use App\Models\ProductOrder;
use App\Models\WalletTransaction;
use App\Support\Money;
use App\Support\UniqueSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The moderator's side of the destinations, the blog, the shop, the
 * wallet, the ads and the inbox. Every route here is behind the
 * `moderate` gate.
 */
class SiteModerationController extends Controller
{
    // ---- Destinations -------------------------------------------------

    public function destinations(Request $request): Response
    {
        $status = $request->string('status')->value();
        $status = in_array($status, Destination::STATUSES, true) ? $status : Destination::STATUS_PENDING;

        return Inertia::render('Moderation/Destinations', [
            'destinations' => Destination::query()
                ->forCards()
                ->where('status', $status)
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Destination $destination): array => [
                    ...$destination->toOwnerArray(),
                    'contributor_email' => $destination->contributor_email,
                ]),
            'suggestions' => DestinationSuggestion::query()
                ->with('destination:id,name,slug')
                ->where('status', Destination::STATUS_PENDING)
                ->oldest()
                ->limit(50)
                ->get()
                ->map(fn (DestinationSuggestion $suggestion): array => $suggestion->toModerationArray())
                ->all(),
            'status' => $status,
        ]);
    }

    public function updateDestination(Request $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'string', Rule::in([Destination::STATUS_APPROVED, Destination::STATUS_REJECTED])],
            'review_note' => ['nullable', 'string', 'max:250'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['status'])) {
            $validated['reviewed_by'] = $request->user()->id;
            $validated['reviewed_at'] = now();
            $validated['review_note'] ??= null;
        }

        $destination->update($validated);

        return back()->with('success', $destination->name.' has been updated.');
    }

    /**
     * Take a suggestion or turn it down.
     *
     * Taking it puts its words at the end of the destination, under the
     * name of whoever sent it, and its photos with the others.
     */
    public function updateSuggestion(Request $request, DestinationSuggestion $suggestion): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([Destination::STATUS_APPROVED, Destination::STATUS_REJECTED])],
        ]);

        $approved = $validated['status'] === Destination::STATUS_APPROVED;

        $changed = DB::transaction(function () use ($request, $suggestion, $approved, $validated): bool {
            $suggestion = DestinationSuggestion::query()->lockForUpdate()->findOrFail($suggestion->id);

            if ($suggestion->status !== Destination::STATUS_PENDING) {
                return false;
            }

            $suggestion->update([
                'status' => $validated['status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if ($approved) {
                $destination = $suggestion->destination;

                $destination->update([
                    'body' => rtrim($destination->body)."\n\n## ".$suggestion->contributor_name."\n\n".$suggestion->body,
                ]);

                $position = (int) $destination->photos()->max('position');

                foreach ($suggestion->photos ?? [] as $path) {
                    $destination->photos()->create(['path' => $path, 'position' => ++$position]);
                }
            }

            return true;
        });

        if ($changed && ! $approved) {
            foreach ($suggestion->photos ?? [] as $path) {
                (new KeepImage)->delete($path);
            }

            $suggestion->update(['photos' => []]);
        }

        return back()->with('success', $approved ? 'Added to the page.' : 'Turned down.');
    }

    // ---- Blog ---------------------------------------------------------

    public function blog(): Response
    {
        return Inertia::render('Moderation/Blog', [
            'posts' => BlogPost::query()
                ->latest()
                ->paginate(20)
                ->through(fn (BlogPost $post): array => [...$post->toCardArray(), 'body' => $post->body]),
        ]);
    }

    public function storePost(Request $request): RedirectResponse
    {
        $validated = $this->validatePost($request);

        BlogPost::query()->create([
            ...$this->postColumns($request, $validated),
            'user_id' => $request->user()->id,
            'slug' => UniqueSlug::for(BlogPost::class, $validated['title'], 'post'),
        ]);

        return back()->with('success', 'The post has been saved.');
    }

    public function updatePost(Request $request, BlogPost $post): RedirectResponse
    {
        $post->update($this->postColumns($request, $this->validatePost($request), $post));

        return back()->with('success', 'The post has been saved.');
    }

    public function destroyPost(BlogPost $post): RedirectResponse
    {
        $post->delete();

        (new KeepImage)->delete($post->cover);

        return back()->with('success', 'The post has been removed.');
    }

    // ---- Shop ---------------------------------------------------------

    public function shop(): Response
    {
        return Inertia::render('Moderation/Shop', [
            'products' => Product::query()
                ->latest()
                ->get()
                ->map(fn (Product $product): array => $product->toCardArray())
                ->all(),
            'orders' => ProductOrder::query()
                ->latest()
                ->paginate(20)
                ->through(fn (ProductOrder $order): array => $order->toListArray()),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        Product::query()->create([
            ...$this->productColumns($request, $validated),
            'slug' => UniqueSlug::for(Product::class, $validated['name'], 'product'),
        ]);

        return back()->with('success', 'The product has been saved.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->productColumns($request, $this->validateProduct($request), $product));

        return back()->with('success', 'The product has been saved.');
    }

    public function updateOrder(Request $request, ProductOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(ProductOrder::NEXT))],
        ]);

        return $order->moveTo($validated['status'])
            ? back()->with('success', 'The order has been updated.')
            : back()->with('error', 'The order has already moved on. Reload the page.');
    }

    // ---- Wallet and ads -----------------------------------------------

    public function wallet(): Response
    {
        return Inertia::render('Moderation/Wallet', [
            'topups' => WalletTransaction::query()
                ->with('user:id,uuid,name,avatar')
                ->where('type', WalletTransaction::TYPE_TOPUP)
                ->where('status', WalletTransaction::STATUS_PENDING)
                ->oldest()
                ->limit(50)
                ->get()
                ->map(fn (WalletTransaction $topup): array => [
                    ...$topup->toListArray(),
                    'user' => $topup->user?->toSummaryArray(),
                ])
                ->all(),
            'ads' => Ad::query()
                ->with('user:id,uuid,name,avatar')
                ->where('status', Ad::STATUS_PENDING)
                ->oldest()
                ->limit(50)
                ->get()
                ->map(fn (Ad $ad): array => [...$ad->toOwnerArray(), 'user' => $ad->user?->toSummaryArray()])
                ->all(),
        ]);
    }

    public function updateTopUp(Request $request, WalletTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([WalletTransaction::STATUS_APPROVED, WalletTransaction::STATUS_REJECTED])],
        ]);

        $error = DB::transaction(function () use ($request, $transaction, $validated): ?string {
            // Every claim to the same payment is locked, so it can only
            // be added once.
            $claims = WalletTransaction::query()
                ->where('method', $transaction->method)
                ->where('reference', $transaction->reference)
                ->lockForUpdate()
                ->get();

            $row = $claims->firstWhere('id', $transaction->id);

            if ($row === null
                || $row->type !== WalletTransaction::TYPE_TOPUP
                || $row->status !== WalletTransaction::STATUS_PENDING) {
                return 'This has already been decided.';
            }

            if ($validated['status'] === WalletTransaction::STATUS_APPROVED
                && $claims->contains('status', WalletTransaction::STATUS_APPROVED)) {
                return 'This payment has already been added to a wallet.';
            }

            $row->update([
                'status' => $validated['status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return null;
        });

        return $error === null
            ? back()->with('success', 'Done.')
            : back()->with('error', $error);
    }

    public function updateAd(Request $request, Ad $ad): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([Ad::STATUS_APPROVED, Ad::STATUS_REJECTED])],
            'review_note' => ['nullable', 'string', 'max:250'],
        ]);

        $changed = DB::transaction(function () use ($ad, $validated): bool {
            $ad = Ad::query()->lockForUpdate()->findOrFail($ad->id);

            // Only a waiting ad can be decided, so a refund is never
            // paid twice.
            if ($ad->status !== Ad::STATUS_PENDING) {
                return false;
            }

            if ($validated['status'] === Ad::STATUS_APPROVED) {
                $ad->update([
                    'status' => Ad::STATUS_APPROVED,
                    'starts_at' => now(),
                    'ends_at' => now()->addDays($ad->days),
                ]);

                return true;
            }

            $ad->update(['status' => Ad::STATUS_REJECTED, 'review_note' => $validated['review_note'] ?? null]);

            WalletTransaction::query()->create([
                'user_id' => $ad->user_id,
                'type' => WalletTransaction::TYPE_REFUND,
                'amount' => $ad->price,
                'status' => WalletTransaction::STATUS_APPROVED,
                'ad_id' => $ad->id,
            ]);

            return true;
        });

        return $changed
            ? back()->with('success', 'Done.')
            : back()->with('error', 'This has already been decided.');
    }

    // ---- Inbox --------------------------------------------------------

    public function messages(): Response
    {
        return Inertia::render('Moderation/Messages', [
            'messages' => ContactMessage::query()
                ->orderByRaw('handled_at is not null')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function updateMessage(ContactMessage $message): RedirectResponse
    {
        $message->update(['handled_at' => $message->handled_at === null ? now() : null]);

        return back();
    }

    // ---- Helpers ------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'min:50', 'max:60000'],
            'published' => ['required', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function postColumns(Request $request, array $validated, ?BlogPost $post = null): array
    {
        return [
            'title' => $validated['title'],
            'excerpt' => $validated['excerpt'],
            'body' => $validated['body'],
            // The date it first went out is kept when it is changed.
            'published_at' => $request->boolean('published') ? ($post?->published_at ?? now()) : null,
            'cover' => $request->hasFile('photo')
                ? (new StoreImage(1200, 630, 'blog'))($request->file('photo'), $post?->cover)
                : $post?->cover,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function productColumns(Request $request, array $validated, ?Product $product = null): array
    {
        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => Money::toMinor($validated['price']),
            'stock' => $validated['stock'],
            'is_active' => $request->boolean('is_active'),
            'photo' => $request->hasFile('photo')
                ? (new StoreImage(900, 900, 'products'))($request->file('photo'), $product?->photo)
                : $product?->photo,
        ];
    }
}
