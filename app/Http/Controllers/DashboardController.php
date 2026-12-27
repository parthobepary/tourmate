<?php

namespace App\Http\Controllers;

use App\Models\BusBooking;
use App\Models\GuideBookingRequest;
use App\Models\Interest;
use App\Models\TourPlan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $trips = TourPlan::query()
            ->where('user_id', $user->id)
            ->forListing()
            ->limit(24)
            ->get();

        // Applications this user sent, most recent first.
        $sent = Interest::query()
            ->where('user_id', $user->id)
            ->with('tourPlan:id,title,slug,start_date,cover_image')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Interest $interest): array => [
                'id' => $interest->id,
                'status' => $interest->status,
                'trip' => [
                    'title' => $interest->tourPlan->title,
                    'slug' => $interest->tourPlan->slug,
                    'start_date' => $interest->tourPlan->start_date->toDateString(),
                ],
            ]);

        // Applications to this user's own trips.
        $received = Interest::query()
            ->whereHas(
                'tourPlan',
                fn ($query) => $query->where('user_id', $user->id)
            )
            // Only real columns go in the column list. `initials` is an
            // accessor, so naming it here would put it in the SELECT and
            // the database would reject it.
            ->with('user:id,uuid,name,avatar')
            ->with('tourPlan:id,title,slug')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Interest $interest): array => [
                'id' => $interest->id,
                'status' => $interest->status,
                'message' => $interest->message,
                'trip' => [
                    'title' => $interest->tourPlan->title,
                    'slug' => $interest->tourPlan->slug,
                ],
                'applicant' => $interest->user->toSummaryArray(),
            ]);

        // The buses this traveller is planning to take. The service and its
        // operator are loaded up front, so the panel does not run a query
        // per booking.
        $bookings = BusBooking::query()
            ->where('user_id', $user->id)
            ->with(['busService.provider', 'provider'])
            ->orderBy('travel_date')
            ->limit(20)
            ->get()
            ->map(fn (BusBooking $booking): array => $booking->toPanelArray());

        // The guide requests this traveller has sent. The guide and the
        // service are loaded up front, so the panel does not run a query
        // per request.
        $guideRequests = GuideBookingRequest::query()
            ->where('user_id', $user->id)
            ->with(['guide:id,name,slug', 'service:id,title'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (GuideBookingRequest $bookingRequest): array => [
                'id' => $bookingRequest->id,
                'status' => $bookingRequest->status,
                'status_label' => GuideBookingRequest::statusLabels()[$bookingRequest->status] ?? $bookingRequest->status,
                'travel_date' => $bookingRequest->travel_date?->toDateString(),
                'guide' => $bookingRequest->guide?->toSearchArray(),
                'service' => $bookingRequest->service?->title,
            ]);

        return Inertia::render('Dashboard', [
            'myTrips' => $trips,
            'interestsSent' => $sent,
            'interestsReceived' => $received,
            'bookings' => $bookings,
            'guideRequests' => $guideRequests,
        ]);
    }
}
