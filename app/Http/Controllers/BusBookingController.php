<?php

namespace App\Http\Controllers;

use App\Models\BusBooking;
use App\Models\BusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;

/**
 * The booking tracker.
 *
 * There is no e-ticket here, and no payment. The app records the intent to
 * travel, links to the operator's own booking site, and keeps the
 * traveller's own confirmation code once they have booked.
 */
class BusBookingController extends Controller
{
    /**
     * Save a service to the panel.
     */
    public function store(Request $request, BusService $service): RedirectResponse
    {
        $validated = $request->validate([
            'travel_date' => ['nullable', 'date'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $booking = BusBooking::query()->create([
            'user_id' => $request->user()->id,
            'bus_service_id' => $service->id,
            'provider_id' => $service->provider_id,
            'status' => BusBooking::STATUS_PLANNED,
            'travel_date' => $validated['travel_date'] ?? now()->toDateString(),
            'seats' => $validated['seats'] ?? 1,
        ]);

        return Redirect::route('dashboard')->with(
            'success',
            'Saved to your panel. Book with '.$service->provider->name.' and paste your confirmation code here.',
        );
    }

    /**
     * Change a booking — the status, the reference code, the notes.
     */
    public function update(Request $request, BusBooking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(BusBooking::STATUSES)],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $booking->update(array_filter(
            $validated,
            fn (mixed $value): bool => $value !== null,
        ));

        return back()->with('success', 'Your booking has been updated.');
    }

    /**
     * Take a booking off the panel.
     */
    public function destroy(BusBooking $booking): RedirectResponse
    {
        $this->authorize('delete', $booking);

        $booking->delete();

        return back()->with('success', 'The booking has been removed from your panel.');
    }
}
