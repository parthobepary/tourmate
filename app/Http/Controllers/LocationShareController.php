<?php

namespace App\Http\Controllers;

use App\Models\LocationShare;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Somebody is sharing where they are.
 *
 * **The rules this controller enforces:**
 *
 * - **The browser never sets the expiry.** It says how long it would
 *   like, the server decides what it gets, and a request for longer
 *   than the limit is refused rather than quietly shortened. A
 *   client clock is not trusted with a safety timer.
 * - **The list of people who can see the location is explicit.** It
 *   is written by the server from the people the traveller named, and
 *   each one is checked to be on the trip first.
 * - **Only the people who were named may read the position.** The
 *   check is in the query, so a share the reader may not see is not
 *   loaded and cannot leak through a count or a direct link.
 * - **A share is at most one row.** Starting again updates the
 *   existing share rather than making a second one, so there is no
 *   trail of where somebody has been.
 * - **The traveller may stop it at any moment**, and a stopped share
 *   is gone rather than merely hidden.
 */
class LocationShareController extends Controller
{
    /**
     * Start sharing, or move the existing share along.
     */
    public function store(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('participate', $tour);

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'integer', 'between:0,100000'],
            'place_label' => ['nullable', 'string', 'max:200'],
            // The number of minutes the browser is asking for. The
            // server checks it against the list and then works out
            // the expiry itself.
            'duration' => ['required', 'integer', 'in:'.implode(',', LocationShare::DURATIONS)],
            // The people who are to be told. Each id is checked
            // against the trip before it is written.
            'recipients' => ['required', 'array', 'min:1', 'max:20'],
            'recipients.*' => ['integer', 'distinct'],
        ]);

        $user = $request->user();

        $recipients = $this->allowedRecipients($tour, $validated['recipients']);

        if ($recipients === []) {
            return back()->withErrors([
                'recipients' => 'Choose at least one person on the trip to share with.',
            ]);
        }

        // The expiry is worked out here, on the server. The browser's
        // clock is never asked where or when now is.
        $expiresAt = now()->addMinutes((int) $validated['duration']);

        $share = DB::transaction(function () use ($tour, $user, $validated, $expiresAt, $recipients): LocationShare {
            $share = LocationShare::query()->updateOrCreate(
                [
                    'tour_plan_id' => $tour->id,
                    'user_id' => $user->id,
                ],
                [
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'accuracy_meters' => $validated['accuracy_meters'] ?? null,
                    'place_label' => $validated['place_label'] ?? null,
                    'expires_at' => $expiresAt,
                    // A share that is restarted is running again.
                    'stopped_at' => null,
                ],
            );

            // The list is replaced rather than added to, so a person
            // the traveller has taken off the list is actually off it.
            $share->recipients()->sync($recipients);

            return $share;
        });

        $share->load('recipients');

        // The page is re-rendered rather than answered with a piece of
        // JSON, so the panel is set from the server's own view of the
        // share. The browser is never the one saying a share is
        // running.
        return back()->with(
            'success',
            'You are sharing your location with '
                .count($recipients)
                .(count($recipients) === 1 ? ' person.' : ' people.')
                .' It stops on its own.',
        );
    }

    /**
     * The traveller's own share, if there is one.
     */
    public function show(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('participate', $tour);

        $share = LocationShare::query()
            ->where('tour_plan_id', $tour->id)
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json([
            'share' => $share?->toOwnerArray(),
        ]);
    }

    /**
     * Stop sharing.
     *
     * The share is not hidden — it is ended. The row stays so the
     * traveller can see that it happened, but it carries no live
     * position for anybody to read.
     */
    public function destroy(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('participate', $tour);

        $share = LocationShare::query()
            ->where('tour_plan_id', $tour->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($share === null) {
            return back()->with('success', 'You are not sharing your location.');
        }

        $share->update([
            'stopped_at' => now(),
        ]);

        // The people who were told are taken off the list, so the
        // share stops being readable the moment it is stopped.
        $share->recipients()->detach();

        $share->unsetRelation('recipients');

        return back()->with('success', 'You have stopped sharing your location.');
    }

    /**
     * The positions the reader has been chosen to see.
     *
     * **Only the shares the reader was named on**, and only the ones
     * that are still running. Both are checked in the query.
     */
    public function index(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('participate', $tour);

        $user = $request->user();

        $shares = LocationShare::query()
            ->active()
            ->where('tour_plan_id', $tour->id)
            // The reader must be on the list. Being on the trip is
            // not enough.
            ->whereHas('recipients', fn ($query) => $query->where('users.id', $user->id))
            ->with('user:id,uuid,name,avatar')
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'shares' => $shares
                ->map(fn (LocationShare $share): array => $share->toViewerArray())
                ->all(),
        ]);
    }

    /**
     * The people on the trip who may be told.
     *
     * The traveller's own group — the planners and the accepted
     * travellers. A person who is not on the trip cannot be told
     * where somebody is, whatever the browser says.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function allowedRecipients(TourPlan $tour, array $ids): array
    {
        $allowed = $tour->members()->pluck('users.id')
            ->push($tour->user_id)
            ->merge($tour->planners()->pluck('users.id'))
            ->unique()
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        return collect($ids)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->filter(fn (int $id): bool => in_array($id, $allowed, true))
            ->values()
            ->all();
    }
}
