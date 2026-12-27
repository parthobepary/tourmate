<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\Notify;
use App\Actions\RecordNotification;
use App\Actions\StartConversation;
use App\Events\InterestAccepted;
use App\Events\InterestReceived;
use App\Http\Requests\InterestRequest;
use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InterestController extends Controller
{
    /**
     * Apply to join a trip.
     */
    public function store(InterestRequest $request, TourPlan $tour): RedirectResponse
    {
        $user = $request->user();

        // The trip may have closed, filled up or changed hands between the
        // page being loaded and the form being submitted.
        if (! $tour->canBeAppliedToBy($user)) {
            return Redirect::route('tours.show', $tour->slug)
                ->with('error', $this->refusalReason($tour, $user));
        }

        $interest = $tour->interests()->create([
            'user_id' => $user->id,
            'message' => $request->validated('message'),
            'status' => Interest::STATUS_PENDING,
        ]);

        // The planner finds out straight away, without a refresh.
        (new BroadcastToRoom())->handle(new InterestReceived($interest));

        // And it is written down, so a planner who closed the tab has
        // not lost the application.
        (new Notify(app(RecordNotification::class)))->interestReceived($interest);

        return Redirect::route('tours.show', $tour->slug)
            ->with('success', 'Your interest has been sent to the planner.');
    }

    /**
     * The planner's applicant list.
     */
    public function index(Request $request, TourPlan $tour): Response
    {
        // Only the planner of the trip sees who applied.
        $this->authorize('update', $tour);

        return Inertia::render('Interests/Index', [
            'tour' => $tour->toShowArray(),
            'interests' => $tour->interests()
                // Only real columns go in the column list. `initials` is
                // an accessor, so naming it here would put it in the
                // SELECT and the database would reject it.
                ->with('user:id,uuid,name,avatar,city')
                ->orderBy('created_at')
                ->get()
                ->map(fn (Interest $interest): array => [
                    'id' => $interest->id,
                    'message' => $interest->message,
                    'status' => $interest->status,
                    'responded_at' => $interest->responded_at?->toDateString(),
                    'applicant' => [
                        ...$interest->user->toSummaryArray(),
                        'city' => $interest->user->city,
                        'profile_url' => route('profile.show', $interest->user),
                    ],
                ])
                ->all(),
            'can_respond' => $request->user()->can('update', $tour),
        ]);
    }

    /**
     * Accept or reject an applicant.
     */
    public function update(Request $request, Interest $interest, StartConversation $startConversation): RedirectResponse
    {
        $this->authorize('respond', $interest);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                Interest::STATUS_ACCEPTED,
                Interest::STATUS_REJECTED,
            ])],
        ]);

        $status = $validated['status'];

        $tour = $interest->tourPlan;

        // Accepting someone on a trip that has since filled up would take
        // more members than the trip allows.
        if ($status === Interest::STATUS_ACCEPTED && ! $tour->hasRoom() && ! $interest->isAccepted()) {
            return Redirect::route('interests.index', $tour->slug)
                ->with('error', 'This trip is already full.');
        }

        $interest->update([
            'status' => $status,
            'responded_at' => now(),
        ]);

        if ($status === Interest::STATUS_ACCEPTED) {
            // They join the trip's group, and get a private thread with
            // the planner.
            $group = $startConversation->forTrip($tour);
            $startConversation->addMember($group, $interest->user);
            $startConversation->between($tour->user, $interest->user);

            // The traveller finds out straight away.
            (new BroadcastToRoom())->handle(new InterestAccepted($interest));

            // And it is written down, so it survives a refresh.
            (new Notify(app(RecordNotification::class)))->interestAccepted($interest);
        }

        // A trip with no room left stops taking applicants.
        if (! $tour->fresh()->hasRoom() && $tour->status === TourPlan::STATUS_OPEN) {
            $tour->update(['status' => TourPlan::STATUS_CLOSED]);
        }

        return Redirect::route('interests.index', $tour->slug)
            ->with('success', $status === Interest::STATUS_ACCEPTED
                ? 'Accepted. They are now on the trip.'
                : 'Application rejected.');
    }

    /**
     * Withdraw an application.
     */
    public function destroy(Request $request, Interest $interest): RedirectResponse
    {
        $this->authorize('delete', $interest);

        $tour = $interest->tourPlan;
        $interest->delete();

        return Redirect::route('tours.show', $tour->slug)
            ->with('success', 'Your interest has been withdrawn.');
    }

    /**
     * Why an application was refused, so the traveller gets a real
     * explanation rather than a generic failure.
     */
    private function refusalReason(TourPlan $tour, User $user): string
    {
        if ($tour->user_id === $user->id) {
            return 'This is your own trip, so you cannot apply to it.';
        }

        if ($tour->interests()->where('user_id', $user->id)->exists()) {
            return 'You have already applied to this trip.';
        }

        if ($tour->status !== TourPlan::STATUS_OPEN) {
            return 'This trip is no longer taking applicants.';
        }

        if (! $tour->hasRoom()) {
            return 'This trip is already full.';
        }

        return 'You cannot apply to this trip.';
    }
}
