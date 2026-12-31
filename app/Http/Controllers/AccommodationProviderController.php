<?php

namespace App\Http\Controllers;

use App\Actions\CheckPlanLimit;
use App\Models\AccommodationListing;
use App\Models\AccommodationProvider;
use App\Support\Money;
use App\Support\UniqueSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The provider's own side of their listing.
 *
 * A provider may edit **their own** listing. They may not approve it,
 * and they may not mark their own price as verified — the price check
 * is a moderator's job, and if the provider could do it the check would
 * be worth nothing.
 */
class AccommodationProviderController extends Controller
{
    /**
     * The provider's own dashboard.
     */
    public function index(Request $request): Response
    {
        $providers = $request->user()
            ->accommodationProviders()
            ->withCount('listings')
            ->get()
            ->map(fn (AccommodationProvider $provider): array => array_merge(
                $provider->toListArray(),
                ['listings_count' => $provider->listings_count],
            ))
            ->all();

        return Inertia::render('Accommodations/Provider/Index', [
            'providers' => $providers,
        ]);
    }

    /**
     * The form for listing a first property.
     */
    public function create(): Response
    {
        return Inertia::render('Accommodations/Provider/Create', [
            'types' => AccommodationListing::typeLabels(),
            'amenities' => AccommodationListing::amenityLabels(),
        ]);
    }

    /**
     * List a property: the account behind it and the listing, together.
     *
     * Both start unchecked, the same as a listing added later.
     */
    public function store(Request $request, CheckPlanLimit $checkLimit): RedirectResponse
    {
        $user = $request->user();

        $listings = AccommodationListing::query()
            ->whereHas('provider', fn ($query) => $query->where('user_id', $user->id))
            ->count();

        if (! $checkLimit->allows($user, 'accommodation_listings', $listings)) {
            return back()->with('error', $checkLimit->message($user, 'accommodation_listings', $listings));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', Rule::in(AccommodationListing::TYPES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'max:40'],
            'website' => ['nullable', 'url:http,https', 'max:250'],
            'address' => ['nullable', 'string', 'max:250'],
            'locality' => ['nullable', 'string', 'max:200'],
            'destination' => ['required', 'string', 'max:200'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', Rule::in(AccommodationListing::AMENITIES)],
        ]);

        $provider = DB::transaction(function () use ($user, $validated): AccommodationProvider {
            $shared = Arr::only($validated, ['name', 'address', 'locality', 'destination']);

            $provider = AccommodationProvider::query()->create([
                ...$shared,
                'phone' => $validated['phone'],
                'website' => $validated['website'] ?? null,
                'slug' => UniqueSlug::for(AccommodationProvider::class, $validated['name'], 'property'),
                'user_id' => $user->id,
                'is_verified' => false,
            ]);

            $provider->listings()->create([
                ...$shared,
                ...Arr::only($validated, ['type', 'description', 'capacity', 'amenities']),
                'slug' => $this->uniqueSlug($validated['name']),
                'price_verified' => false,
                'is_approved' => false,
            ]);

            return $provider;
        });

        return redirect()
            ->route('accommodations.provider.show', $provider->id)
            ->with('status', $provider->name.' has been added. A moderator will check it before it appears.');
    }

    /**
     * Change the provider's own details.
     */
    public function update(Request $request, AccommodationProvider $provider): RedirectResponse
    {
        $this->authorize('update', $provider);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'website' => ['nullable', 'url', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:300'],
            'locality' => ['nullable', 'string', 'max:200'],
            'destination' => ['nullable', 'string', 'max:200'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $provider->update($validated);

        return back()->with('status', 'Your details have been updated.');
    }

    /**
     * Change the listing.
     *
     * The price may be typed, but it is **not** shown until a moderator
     * has checked it — so changing the price does not change what the
     * traveller sees.
     */
    public function updateListing(Request $request, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('update', $listing);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', Rule::in(AccommodationListing::TYPES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:300'],
            'locality' => ['nullable', 'string', 'max:200'],
            'destination' => ['nullable', 'string', 'max:200'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', Rule::in(AccommodationListing::AMENITIES)],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0', 'gte:price_min'],
            'currency' => ['nullable', 'string', 'size:3', Rule::in(Money::currencies())],
            'booking_url' => ['nullable', 'url', 'max:500'],
        ]);

        // A price the provider has changed is **not** a price that has
        // been checked. The verification is dropped, so the traveller
        // is never shown a price from before the change.
        if (array_key_exists('price_min', $validated) || array_key_exists('price_max', $validated)) {
            $validated['price_verified'] = false;
            $validated['price_verified_at'] = null;
        }

        DB::transaction(function () use ($listing, $validated): void {
            $listing->update($validated);
        });

        return back()->with('status', $listing->name.' has been updated.');
    }

    /**
     * Add a listing under this provider.
     *
     * A new listing starts **unapproved**. It does not appear in the
     * search until a moderator has checked it.
     */
    public function storeListing(
        Request $request,
        AccommodationProvider $provider,
        CheckPlanLimit $checkLimit,
    ): RedirectResponse {
        $this->authorize('createListing', $provider);

        // The plan's limit on property listings, checked on the server
        // before anything is written.
        $listings = $provider->listings()->count();

        if (! $checkLimit->allows($request->user(), 'accommodation_listings', $listings)) {
            return back()->with('error', $checkLimit->message($request->user(), 'accommodation_listings', $listings));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', Rule::in(AccommodationListing::TYPES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:300'],
            'locality' => ['nullable', 'string', 'max:200'],
            'destination' => ['nullable', 'string', 'max:200'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', Rule::in(AccommodationListing::AMENITIES)],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0', 'gte:price_min'],
            'currency' => ['nullable', 'string', 'size:3', Rule::in(Money::currencies())],
            'booking_url' => ['nullable', 'url', 'max:500'],
        ]);

        $listing = DB::transaction(function () use ($provider, $validated): AccommodationListing {
            return $provider->listings()->create([
                ...$validated,
                'slug' => $this->uniqueSlug($validated['name']),
                'price_verified' => false,
                'price_verified_at' => null,
                'is_approved' => false,
            ]);
        });

        return back()->with('status', $listing->name.' has been added. A moderator will check it before it appears.');
    }

    /**
     * A slug nobody else is using.
     */
    private function uniqueSlug(string $name): string
    {
        $base = str($name)->slug()->value() ?: 'place';

        $slug = $base;
        $suffix = 2;

        while (AccommodationListing::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
