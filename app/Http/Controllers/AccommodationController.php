<?php

namespace App\Http\Controllers;

use App\Models\AccommodationListing;
use App\Models\AccommodationListingReport;
use App\Models\AccommodationProvider;
use App\Support\AccommodationSearchQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Finding somewhere to stay.
 *
 * **The rules this controller works by:**
 *
 * - **A price is shown only when a moderator has checked it.** The
 *   listing's `price_verified` flag decides, and nothing else does.
 * - **The app never shows a room, a date or a booking.** It has no way
 *   of knowing which nights are free. The link out goes to the
 *   provider's own page, and the page says plainly that booking there
 *   is not a booking here.
 * - **A sponsored listing is labelled**, everywhere it appears.
 * - **An unapproved listing never reaches a traveller.** It is not in
 *   the search, and a direct link to it is a 404.
 */
class AccommodationController extends Controller
{
    /**
     * The search.
     */
    public function index(Request $request): Response
    {
        $query = AccommodationSearchQuery::fromRequest($request);

        $listings = $query->listings();

        return Inertia::render('Accommodations/Index', [
            'listings' => $listings
                ->map(fn (AccommodationListing $listing): array => $listing->toSearchArray())
                ->values()
                ->all(),
            'filters' => $query->toArray(),
            'destinations' => AccommodationSearchQuery::destinations(),
            'localities' => AccommodationSearchQuery::localities(),
            'types' => AccommodationListing::typeLabels(),
            'amenities' => AccommodationListing::amenityLabels(),
        ]);
    }

    /**
     * One property, in detail.
     */
    public function show(Request $request, AccommodationListing $property): Response
    {
        $listing = $property;

        // A listing the reader may not see is a 404, not a 403 — a 403
        // would tell them it exists.
        if (! $listing->isApproved() && ! $request->user()?->isModerator()) {
            abort(404);
        }

        $listing->load('provider');

        return Inertia::render('Accommodations/Show', [
            'listing' => $listing->toDetailArray(),
            'reportReasons' => collect(AccommodationListingReport::reasonLabels())
                ->map(fn (string $label, string $value): array => [
                    'value' => $value,
                    'label' => $label,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Put a property on a trip's shortlist.
     *
     * A shortlist is **not** a booking. Nothing is reserved, and the
     * trip page says so.
     */
    public function storeOnTrip(Request $request, \App\Models\TourPlan $tour): RedirectResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'accommodation_listing_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('accommodation_listings', 'id')],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $listing = AccommodationListing::query()
            ->where('id', $validated['accommodation_listing_id'])
            ->where('is_approved', true)
            ->first();

        if ($listing === null) {
            return back()->with('error', 'We could not find that place.');
        }

        $already = $tour->accommodations()
            ->where('accommodation_listing_id', $listing->id)
            ->exists();

        if ($already) {
            return back()->with('status', $listing->name.' is already on the list.');
        }

        $position = (int) $tour->accommodations()->max('position');

        DB::transaction(function () use ($tour, $listing, $validated, $position): void {
            $tour->accommodations()->create([
                'accommodation_listing_id' => $listing->id,
                'note' => $validated['note'] ?? null,
                'position' => $position + 1,
            ]);
        });

        return back()->with('status', $listing->name.' is on the shortlist.');
    }

    /**
     * Take a property off the trip's shortlist.
     */
    public function destroyFromTrip(Request $request, \App\Models\TourPlan $tour, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('update', $tour);

        $tour->accommodations()
            ->where('accommodation_listing_id', $listing->id)
            ->delete();

        return back()->with('status', 'Removed from the shortlist.');
    }

    /**
     * The shortlist, side by side.
     *
     * The comparison shows the same facts for every property, and shows
     * **nothing** for a price that has not been checked — a blank
     * there is honest, and a made-up number is not.
     */
    public function compare(Request $request, \App\Models\TourPlan $tour): Response
    {
        // A trip the reader may not find is a 404, not a 403. A 403
        // would tell them the trip exists, and the point of keeping it
        // out of the list is that they cannot reach it at all.
        abort_unless($tour->isVisibleTo($request->user()), 404);

        $entries = $tour->accommodations()
            ->with('listing.provider')
            ->orderBy('position')
            ->get();

        return Inertia::render('Accommodations/Compare', [
            'tour' => ['id' => $tour->id, 'title' => $tour->title, 'slug' => $tour->slug],
            'listings' => $entries
                ->map(fn ($entry): array => array_merge(
                    $entry->listing?->toCompareArray() ?? [],
                    ['shortlist_id' => $entry->id, 'note' => $entry->note],
                ))
                ->values()
                ->all(),
        ]);
    }

    /**
     * The properties this provider manages.
     */
    public function providerDashboard(Request $request, AccommodationProvider $provider): Response
    {
        $this->authorize('view', $provider);

        $provider->load('listings');

        return Inertia::render('Accommodations/Provider/Show', [
            'provider' => $provider->toListArray(),
            'listings' => $provider->listings
                ->map(fn (AccommodationListing $listing): array => $listing->toOwnerArray())
                ->values()
                ->all(),
            'types' => AccommodationListing::typeLabels(),
            'amenities' => AccommodationListing::amenityLabels(),
        ]);
    }
}
