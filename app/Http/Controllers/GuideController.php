<?php

namespace App\Http\Controllers;

use App\Models\GuideBookingRequest;
use App\Models\GuideProfile;
use App\Models\GuideReport;
use App\Models\TourPlan;
use App\Support\GuideSearchQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Finding a local guide.
 *
 * **The rules this controller works by:**
 *
 * - **The app never certifies a person.** There is no background check
 *   and no identity verification, so there is no "verified guide"
 *   badge. What a moderator approves is **the listing** — the guide's
 *   own description of their own work — not the person.
 * - **A rate is shown only when a moderator has checked it**, exactly as
 *   an accommodation listing's price is.
 * - **Contact details are protected.** A traveller cannot read a
 *   guide's phone number, email or WhatsApp until a request has been
 *   **accepted**. Before that the details never leave the server, so
 *   the page cannot be scraped for phone numbers.
 * - **A request is a request, not a booking.** There is no payment and
 *   no confirmation, so the app never says a booking is confirmed.
 */
class GuideController extends Controller
{
    /**
     * The search.
     */
    public function index(Request $request): Response
    {
        $query = GuideSearchQuery::fromRequest($request);

        $guides = $query->guides();

        return Inertia::render('Guides/Index', [
            'guides' => $guides
                ->map(fn (GuideProfile $guide): array => $guide->toSearchArray())
                ->values()
                ->all(),
            'filters' => $query->toArray(),
            'destinations' => GuideSearchQuery::destinations(),
            'languages' => GuideProfile::languageLabels(),
            'specialities' => GuideProfile::specialityLabels(),
            // Whether the reader already has a guide listing, so the
            // header offers "My guide listing" rather than "Become a guide".
            'hasGuideListing' => $request->user() !== null
                && GuideProfile::query()->where('user_id', $request->user()->id)->exists(),
        ]);
    }

    /**
     * One guide, in detail.
     */
    public function show(Request $request, GuideProfile $guide): Response
    {
        // A guide the reader may not find is a 404, not a 403 — a 403
        // would tell them it exists.
        if (! $guide->isApproved() && ! $request->user()?->isModerator()) {
            abort(404);
        }

        $guide->load(['services', 'reviews' => fn ($query) => $query->where('is_approved', true)]);

        // The contact details are **not** part of the guide's own
        // shape. They are added here, and only for somebody entitled to
        // see them — the guide themselves, a moderator, or a traveller
        // whose request the guide has accepted.
        $contact = $this->contactFor($request, $guide);

        return Inertia::render('Guides/Show', [
            'guide' => $guide->toDetailArray(),
            'reviews' => $guide->reviews
                ->map(fn ($review): array => $review->toListArray())
                ->values()
                ->all(),
            'contact' => $contact,
            'can_request' => $request->user() !== null
                && ! $request->user()->isModerator()
                && $guide->user_id !== $request->user()->id,
            'can_report' => $request->user() !== null
                && $guide->user_id !== $request->user()->id,
            'services' => $guide->services
                ->map(fn ($service): array => $service->toArray())
                ->values()
                ->all(),
            // The reasons a report may be made with. They are given to
            // the browser so the menu is the app's own list rather than
            // a free-text field nobody can check.
            'reportReasons' => GuideReport::reasonLabels(),
            'reportKinds' => GuideReport::kindLabels(),
            // The traveller's own trips, so a request can be attached to
            // one. Only the traveller's own rows are listed.
            'tours' => $request->user() !== null
                ? TourPlan::query()
                    ->where('user_id', $request->user()->id)
                    ->orderByDesc('start_date')
                    ->limit(20)
                    ->get(['id', 'title'])
                    ->map(fn (TourPlan $tour): array => [
                        'id' => $tour->id,
                        'title' => $tour->title,
                    ])
                    ->values()
                    ->all()
                : [],
        ]);
    }

    /**
     * Send a guide a request.
     *
     * This is a **request**, not a booking. The traveller asks; the
     * guide answers; nothing is charged and nothing is reserved. The
     * traveller can cancel, and a cancelled request earns no review.
     */
    public function storeRequest(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('view', $guide);

        $validated = $request->validate([
            'guide_service_id' => ['nullable', 'integer', Rule::exists('guide_services', 'id')],
            'tour_plan_id' => ['nullable', 'integer', Rule::exists('tour_plans', 'id')],
            'travel_date' => ['nullable', 'date', 'after_or_equal:today'],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        // A guide cannot ask themselves.
        if ($guide->user_id === $request->user()->id) {
            return back()->with('error', 'You cannot send yourself a request.');
        }

        // The same traveller cannot send the same guide a second open
        // request — otherwise the guide's inbox fills with duplicates.
        $already = GuideBookingRequest::query()
            ->where('guide_profile_id', $guide->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [
                GuideBookingRequest::STATUS_REQUESTED,
                GuideBookingRequest::STATUS_ACCEPTED,
            ])
            ->exists();

        if ($already) {
            return back()->with('status', 'You already have a request open with this guide.');
        }

        // The service must belong to this guide. A browser can send any
        // id, so the server checks.
        if (isset($validated['guide_service_id'])) {
            $belongs = $guide->services()
                ->where('id', $validated['guide_service_id'])
                ->exists();

            if (! $belongs) {
                unset($validated['guide_service_id']);
            }
        }

        $bookingRequest = DB::transaction(function () use ($guide, $request, $validated): GuideBookingRequest {
            $bookingRequest = GuideBookingRequest::query()->create([
                'guide_profile_id' => $guide->id,
                'user_id' => $request->user()->id,
                ...$validated,
                'party_size' => $validated['party_size'] ?? 1,
                'status' => GuideBookingRequest::STATUS_REQUESTED,
            ]);

            // The status is explicit and every change is recorded, so
            // the history of a request can be read back.
            $bookingRequest->events()->create([
                'user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => GuideBookingRequest::STATUS_REQUESTED,
                'note' => 'The request was sent.',
            ]);

            return $bookingRequest;
        });

        return back()->with('status', 'Your request has been sent to '.$guide->name.'.');
    }

    /**
     * The contact details, if this reader is entitled to them.
     *
     * @return array<string, string>|null
     */
    private function contactFor(Request $request, GuideProfile $guide): ?array
    {
        $user = $request->user();

        // The guide sees their own details.
        if ($user !== null && $guide->user_id === $user->id) {
            return $this->contactDetails($guide);
        }

        // A moderator sees them, because they are the ones checking.
        if ($user !== null && $user->isModerator()) {
            return $this->contactDetails($guide);
        }

        if ($user === null) {
            return null;
        }

        // A traveller sees them once the guide has **accepted** their
        // request. Until then the details never leave the server.
        $accepted = GuideBookingRequest::query()
            ->where('guide_profile_id', $guide->id)
            ->where('user_id', $user->id)
            ->where('status', GuideBookingRequest::STATUS_ACCEPTED)
            ->exists();

        return $accepted ? $this->contactDetails($guide) : null;
    }

    /**
     * The guide's own contact details.
     *
     * @return array<string, string>
     */
    private function contactDetails(GuideProfile $guide): array
    {
        return [
            'phone' => (string) $guide->phone,
            'email' => (string) $guide->email,
            'whatsapp' => (string) $guide->whatsapp,
        ];
    }
}
