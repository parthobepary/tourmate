<?php

namespace App\Http\Controllers;

use App\Models\TourPlan;
use App\Models\TripOfflineBundle;
use App\Support\OfflineBundle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The trip's offline bundle.
 *
 * **The client holds the cache; the server decides what may be in it.**
 *
 * The traveller's phone keeps the copy. The server keeps only a note
 * of it — when it was made, which revision it was, and when it goes
 * stale — so that the page can tell an offline traveller whether the
 * plan in front of them is today's plan or last week's.
 *
 * **The server never sends a sensitive document**, and the client is
 * not asked for one. The rule is in `OfflineBundle::payload()` and the
 * client only ever receives what that method decided.
 */
class TripOfflineController extends Controller
{
    /**
     * The bundle the client may cache.
     *
     * The response says when it was made and when it goes stale, so
     * the client does not have to guess either.
     */
    public function show(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('participate', $tour);

        return response()->json(OfflineBundle::payload($tour, $request->user()));
    }

    /**
     * Note that the client has a bundle.
     *
     * The client says "I have it, and here is which revision", and the
     * server writes down when it was made and when it goes stale. The
     * client is not trusted with the expiry — the server decides it.
     */
    public function sync(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('participate', $tour);

        $validated = $request->validate([
            'revision' => ['nullable', 'string', 'max:64'],
        ]);

        $bundle = OfflineBundle::record(
            $tour,
            $request->user(),
            $validated['revision'] ?? null
        );

        return response()->json([
            'bundle' => $bundle->toListArray(),
            'fresh_hours' => OfflineBundle::FRESH_HOURS,
        ]);
    }

    /**
     * The state of the bundle, for the page's indicator.
     *
     * This is what the "last synced" and "stale" labels are built from.
     */
    public function status(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('participate', $tour);

        $bundle = TripOfflineBundle::query()
            ->where('tour_plan_id', $tour->id)
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json([
            'bundle' => $bundle?->toListArray(),
            'current_revision' => OfflineBundle::revision($tour),
            'fresh_hours' => OfflineBundle::FRESH_HOURS,
            // A bundle that is older than the trip's own revision is
            // behind the plan, whether or not it has expired.
            'is_behind' => $bundle !== null
                && $bundle->revision !== null
                && $bundle->revision !== OfflineBundle::revision($tour),
        ]);
    }

    /**
     * Throw the bundle away.
     *
     * This is what a sign-out does: the server forgets that this
     * traveller holds a bundle, so the next device does not inherit a
     * "synced" claim that is not true of it.
     */
    public function destroy(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('participate', $tour);

        OfflineBundle::forget($tour, $request->user());

        return response()->json([
            'cleared' => true,
        ]);
    }
}
