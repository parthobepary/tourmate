<?php

namespace App\Http\Controllers;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Who is helping to plan a trip.
 *
 * A trip can be planned by one person or by a group of friends. The
 * people added here can edit the trip and share the applicant list, but
 * they do not own it and they do not delete it.
 */
class TripPlannerController extends Controller
{
    /**
     * Invite somebody to help plan the trip.
     */
    public function store(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user) {
            return back()->with('error', 'Nobody has that email address yet.');
        }

        if ($user->id === $tour->user_id) {
            return back()->with('error', 'You are already the owner of this trip.');
        }

        if ($tour->planners()->where('users.id', $user->id)->exists()) {
            return back()->with('error', $user->name.' is already helping to plan this trip.');
        }

        $tour->planners()->attach($user->id, ['role' => 'planner']);

        // The new planner joins the trip's group chat, so they can talk
        // to the travellers as they are accepted.
        $group = app(\App\Actions\StartConversation::class)->forTrip($tour->fresh());

        return back()->with('success', $user->name.' can now help plan this trip.');
    }

    /**
     * Stop somebody helping to plan the trip.
     */
    public function destroy(Request $request, TourPlan $tour, User $user): RedirectResponse
    {
        $this->authorize('update', $tour);

        // The owner cannot be removed — they are not on the pivot.
        if ($user->id === $tour->user_id) {
            return back()->with('error', 'The owner of the trip cannot be removed.');
        }

        $tour->planners()->detach($user->id);

        return back()->with('success', $user->name.' is no longer helping to plan this trip.');
    }

    /**
     * Search for people to invite.
     *
     * The trip page has no way of listing every user in the world, so
     * the planner types a name or an email and this returns the handful
     * that could be invited.
     */
    public function search(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('update', $tour);

        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json([]);
        }

        $users = User::query()
            // Only real columns go in the column list — `initials` and
            // `avatar_url` are accessors, and naming them here would put
            // them in the SELECT.
            ->select('id', 'uuid', 'name', 'email', 'avatar')
            ->where('id', '!=', $tour->user_id)
            ->where(function ($query) use ($term): void {
                $query->where('name', 'like', $term.'%')
                    ->orWhere('email', 'like', $term.'%');
            })
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (User $user): array => [
                ...$user->toSummaryArray(),
                'email' => $user->email,
            ]);

        return response()->json($users);
    }
}
