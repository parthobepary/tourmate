<?php

namespace App\Http\Controllers;

use App\Models\AccommodationListing;
use App\Models\AccommodationListingReport;
use App\Models\AccommodationProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The moderator's side of the accommodation catalogue.
 *
 * **A moderator is the only person who can approve a listing or say
 * that a price has been checked.** The provider cannot approve their
 * own listing and cannot mark their own price as verified — if they
 * could, the check would be worth nothing.
 *
 * The catalogue is the source of truth. A provider's own description is
 * shown as the provider's own writing, and a price is only ever shown
 * once it has been checked here.
 */
class AccommodationAdminController extends Controller
{
    /**
     * The listings waiting for a decision.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', AccommodationListing::class);

        $status = $request->query('status', 'pending');

        // An unknown status would match nothing at all, which reads as
        // an empty queue rather than as a mistake.
        if (! in_array($status, ['pending', 'approved', 'all'], true)) {
            $status = 'pending';
        }

        $query = AccommodationListing::query()
            ->with('provider')
            ->orderByDesc('created_at');

        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        $listings = $query->paginate(20)->withQueryString();

        $listings->setCollection(
            $listings->getCollection()
                ->map(fn (AccommodationListing $listing): array => $listing->toOwnerArray()),
        );

        return Inertia::render('Accommodations/Admin/Index', [
            'listings' => $listings,
            'status' => $status,
        ]);
    }

    /**
     * The reports about listings.
     */
    public function reports(Request $request): Response
    {
        $this->authorize('viewAny', AccommodationListingReport::class);

        $status = $request->query('status', AccommodationListingReport::STATUS_PENDING);

        if (! in_array($status, AccommodationListingReport::STATUSES, true)) {
            $status = AccommodationListingReport::STATUS_PENDING;
        }

        $reports = AccommodationListingReport::query()
            ->with(['listing:id,name,accommodation_provider_id', 'reporter:id,uuid,name,avatar'])
            ->where('status', $status)
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $reports->setCollection(
            $reports->getCollection()
                ->map(fn (AccommodationListingReport $report): array => $report->toModerationArray()),
        );

        return Inertia::render('Accommodations/Admin/Reports', [
            'reports' => $reports,
            'status' => $status,
            'statuses' => AccommodationListingReport::STATUSES,
            'reasons' => AccommodationListingReport::reasonLabels(),
        ]);
    }

    /**
     * Approve a listing, so it becomes visible to travellers.
     */
    public function approve(Request $request, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('approve', $listing);

        $listing->update([
            'is_approved' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return back()->with('status', $listing->name.' is now listed.');
    }

    /**
     * Take a listing off the site.
     *
     * The row is kept, so a moderator can see what happened and the
     * provider can put it right.
     */
    public function unapprove(Request $request, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('approve', $listing);

        $listing->update([
            'is_approved' => false,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return back()->with('status', $listing->name.' is no longer listed.');
    }

    /**
     * Say that the price has been checked.
     *
     * This is the switch that makes the price visible at all. A
     * moderator also records **when** they checked it, because the
     * page says how old the price is.
     */
    public function verifyPrice(Request $request, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('verifyPrice', $listing);

        $validated = $request->validate([
            'price_min' => ['required', 'integer', 'min:0'],
            'price_max' => ['required', 'integer', 'min:0', 'gte:price_min'],
            'currency' => ['required', 'string', 'size:3', Rule::in(\App\Support\Money::currencies())],
        ]);

        $listing->update([
            ...$validated,
            'price_verified' => true,
            'price_verified_at' => now(),
        ]);

        return back()->with('status', 'The price of '.$listing->name.' has been checked.');
    }

    /**
     * Say that the price could not be checked.
     *
     * The price is kept on the row — it may well be right — but it is
     * **not shown**, because a price nobody has checked is not one the
     * app is willing to show.
     */
    public function unverifyPrice(Request $request, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('verifyPrice', $listing);

        $listing->update([
            'price_verified' => false,
            'price_verified_at' => null,
        ]);

        return back()->with('status', 'The price of '.$listing->name.' is no longer shown.');
    }

    /**
     * Remove a listing from the site.
     */
    public function destroy(Request $request, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('delete', $listing);

        $listing->delete();

        return back()->with('status', 'The listing has been removed.');
    }

    /**
     * What a moderator did about a report.
     */
    public function resolveReport(Request $request, AccommodationListingReport $report): RedirectResponse
    {
        $this->authorize('viewAny', AccommodationListingReport::class);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(AccommodationListingReport::STATUSES)],
            'resolution' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            ...$validated,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return back()->with('status', 'The report has been updated.');
    }

    /**
     * Add a property on a provider's behalf.
     *
     * A moderator can add a listing for a provider who cannot manage
     * their own account yet. The listing starts **unapproved**, like any
     * other — the check still happens.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', AccommodationListing::class);

        $validated = $request->validate([
            'accommodation_provider_id' => ['required', 'integer', Rule::exists('accommodation_providers', 'id')],
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', Rule::in(AccommodationListing::TYPES)],
            'destination' => ['nullable', 'string', 'max:200'],
            'locality' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:2000'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0', 'gte:price_min'],
            'currency' => ['nullable', 'string', 'size:3', Rule::in(\App\Support\Money::currencies())],
            'booking_url' => ['nullable', 'url', 'max:500'],
        ]);

        $provider = AccommodationProvider::query()->findOrFail($validated['accommodation_provider_id']);

        $listing = DB::transaction(function () use ($provider, $validated): AccommodationListing {
            return $provider->listings()->create([
                ...$validated,
                'slug' => $this->uniqueSlug($validated['name']),
                // A price a moderator typed is not the same as a price
                // a moderator **checked**, so it starts unverified.
                'price_verified' => false,
                'price_verified_at' => null,
                'is_approved' => false,
            ]);
        });

        return back()->with('status', $listing->name.' has been added and is waiting to be checked.');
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
