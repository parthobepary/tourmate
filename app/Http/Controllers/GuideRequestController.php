<?php

namespace App\Http\Controllers;

use App\Models\GuideBookingRequest;
use App\Models\GuideBookingRequestEvent;
use App\Models\GuideProfile;
use App\Models\GuideReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The traveller's side of a booking request.
 *
 * **The rules this controller works by:**
 *
 * - **Only the two sides may see a request.** The traveller and the
 *   guide.
 * - **A request can be cancelled by either side**, with a reason, so
 *   the record says what happened.
 * - **Only the traveller may mark the job done**, and **only the
 *   traveller may write the review** — and only for a request they
 *   completed. A declined or cancelled request earns nothing.
 */
class GuideRequestController extends Controller
{
    /**
     * The traveller's requests.
     */
    public function index(Request $request): Response
    {
        $requests = GuideBookingRequest::query()
            ->where('user_id', $request->user()->id)
            ->with(['guide', 'service', 'review'])
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Guides/Requests/Index', [
            'requests' => $requests
                ->map(fn (GuideBookingRequest $bookingRequest): array => $bookingRequest->toRequesterArray())
                ->values()
                ->all(),
        ]);
    }

    /**
     * One request, with its history.
     */
    public function show(Request $request, GuideBookingRequest $bookingRequest): Response
    {
        $this->authorize('view', $bookingRequest);

        $bookingRequest->load(['guide', 'service', 'tourPlan', 'events.actor', 'review']);

        return Inertia::render('Guides/Requests/Show', [
            'bookingRequest' => $bookingRequest->toRequesterArray(),
            'history' => $bookingRequest->events
                ->map(fn (GuideBookingRequestEvent $event): array => $event->toArray())
                ->values()
                ->all(),
            // Whether this traveller may write a review, decided by the
            // request's own state rather than by a prop the browser
            // can change.
            'can_review' => $request->user()->can('createFor', $bookingRequest),
        ]);
    }

    /**
     * Cancel a request.
     */
    public function cancel(Request $request, GuideBookingRequest $bookingRequest): RedirectResponse
    {
        $this->authorize('cancel', $bookingRequest);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($bookingRequest, $request, $validated): void {
            $from = $bookingRequest->status;

            $bookingRequest->status = GuideBookingRequest::STATUS_CANCELLED;
            $bookingRequest->cancelled_at = now();
            $bookingRequest->cancellation_reason = $validated['reason'] ?? null;
            $bookingRequest->save();

            GuideBookingRequestEvent::query()->create([
                'guide_booking_request_id' => $bookingRequest->id,
                'user_id' => $request->user()->id,
                'from_status' => $from,
                'to_status' => GuideBookingRequest::STATUS_CANCELLED,
                'note' => $validated['reason'] ?? null,
            ]);
        });

        return back()->with('status', 'The request has been cancelled.');
    }

    /**
     * Mark the job as done.
     *
     * **This is what earns the right to write a review.** Only the
     * traveller may do it, and only for a request the guide has
     * accepted.
     */
    public function complete(Request $request, GuideBookingRequest $bookingRequest): RedirectResponse
    {
        $this->authorize('complete', $bookingRequest);

        DB::transaction(function () use ($bookingRequest, $request): void {
            $from = $bookingRequest->status;

            $bookingRequest->status = GuideBookingRequest::STATUS_COMPLETED;
            $bookingRequest->completed_at = now();
            $bookingRequest->save();

            GuideBookingRequestEvent::query()->create([
                'guide_booking_request_id' => $bookingRequest->id,
                'user_id' => $request->user()->id,
                'from_status' => $from,
                'to_status' => GuideBookingRequest::STATUS_COMPLETED,
                'note' => 'The traveller confirmed the job was done.',
            ]);
        });

        return back()->with('status', 'Thank you. You can now leave a review.');
    }

    /**
     * Write a review.
     *
     * The review points at the completed request. The column is not
     * nullable, so a review without a completed request cannot exist —
     * the eligibility check and the schema agree.
     */
    public function storeReview(Request $request, GuideBookingRequest $bookingRequest): RedirectResponse
    {
        $this->authorize('createFor', $bookingRequest);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($bookingRequest, $request, $validated): void {
            GuideReview::query()->create([
                'guide_profile_id' => $bookingRequest->guide_profile_id,
                'user_id' => $request->user()->id,
                'guide_booking_request_id' => $bookingRequest->id,
                ...$validated,
                'is_approved' => true,
            ]);

            $this->recount($bookingRequest->guide_profile_id);
        });

        return back()->with('status', 'Thank you for the review.');
    }

    /**
     * Update the guide's rating from the reviews that passed the
     * eligibility check.
     *
     * Only **approved** reviews count, so a hidden review does not
     * move the average.
     */
    private function recount(int $guideId): void
    {
        $reviews = GuideReview::query()
            ->where('guide_profile_id', $guideId)
            ->where('is_approved', true)
            ->get(['rating']);

        $count = $reviews->count();

        GuideProfile::query()
            ->where('id', $guideId)
            ->update([
                'rating_count' => $count,
                'rating' => $count === 0 ? 0 : round($reviews->avg('rating') ?? 0, 2),
            ]);
    }
}
