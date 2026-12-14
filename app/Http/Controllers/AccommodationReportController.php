<?php

namespace App\Http\Controllers;

use App\Models\AccommodationListing;
use App\Models\AccommodationListingReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Reporting a listing.
 *
 * A traveller may report a listing whose price is wrong, whose details
 * are out of date, or which should not be on the site at all. The
 * report lands in a moderator's queue.
 */
class AccommodationReportController extends Controller
{
    /**
     * Report a listing.
     */
    public function store(Request $request, AccommodationListing $listing): RedirectResponse
    {
        $this->authorize('report', $listing);

        $validated = $request->validate([
            'reason' => ['required', 'string', Rule::in(AccommodationListingReport::REASONS)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        AccommodationListingReport::query()->create([
            'accommodation_listing_id' => $listing->id,
            'user_id' => $request->user()->id,
            ...$validated,
        ]);

        return back()->with('status', 'Thank you. We will look at this.');
    }
}
