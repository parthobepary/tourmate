<?php

namespace App\Http\Controllers;

use App\Models\TourPlan;
use App\Models\TripCompletion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Closing a trip off.
 *
 * The planner says the trip happened and confirms who actually went.
 * Those confirmations are what a traveller's standing is counted from,
 * so this is the one place that writes them.
 *
 * Membership is not the same as attendance. Somebody can be accepted
 * onto a trip in October and not get on the bus in December, and a
 * figure that could not tell those apart would be worth nothing to the
 * next planner reading it.
 */
class TripCompletionController extends Controller
{
    /**
     * Mark the trip finished and record who travelled.
     */
    public function store(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('update', $tour);

        if ($tour->isComplete()) {
            return back()->with('error', 'This trip has already been closed off.');
        }

        if (! $tour->hasStarted()) {
            return back()->with('error', 'This trip has not started yet.');
        }

        $validated = $request->validate([
            'travellers' => ['present', 'array', 'max:100'],
            'travellers.*' => ['integer'],
        ]);

        // The ids come from the browser, so they are checked against the
        // people actually on the trip. Somebody who was never on it
        // cannot be handed a completion.
        $onTrip = $tour->everyone()->pluck('id');

        $travelled = collect($validated['travellers'])
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->intersect($onTrip)
            ->values();

        // The trip closing and the attendance landing together. A trip
        // marked done whose confirmations failed to write would credit
        // nobody and could never be corrected — `canBeCompletedBy()`
        // refuses a trip that is already complete.
        DB::transaction(function () use ($tour, $travelled, $request): void {
            foreach ($travelled as $userId) {
                TripCompletion::query()->create([
                    'tour_plan_id' => $tour->id,
                    'user_id' => $userId,
                    'confirmed_by_id' => $request->user()->id,
                ]);
            }

            $tour->update([
                'status' => TourPlan::STATUS_DONE,
                'completed_at' => now(),
            ]);
        });

        $count = $travelled->count();

        return back()->with(
            'success',
            $count === 1
                ? 'The trip is closed off, with one traveller confirmed.'
                : "The trip is closed off, with {$count} travellers confirmed."
        );
    }

    /**
     * Reopen a trip that was closed off by mistake.
     *
     * The confirmations go with it. Leaving them behind would keep
     * handing out credit for a trip that is no longer finished, and the
     * unique key would then refuse the trip ever being closed again.
     */
    public function destroy(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('update', $tour);

        if (! $tour->isComplete()) {
            return back()->with('error', 'This trip is not closed off.');
        }

        DB::transaction(function () use ($tour): void {
            $tour->completions()->delete();

            $tour->update([
                'status' => TourPlan::STATUS_CLOSED,
                'completed_at' => null,
            ]);
        });

        return back()->with('success', 'The trip was reopened.');
    }

    /**
     * The people a planner may tick, and whether each one is already
     * confirmed.
     *
     * @return list<array<string, mixed>>
     */
    public static function travellers(TourPlan $tour, ?Collection $members = null): array
    {
        $confirmed = $tour->completions()->pluck('user_id')->all();

        return $tour->everyone($members)->map(fn (User $person): array => [
            ...$person->toSummaryArray(),
            'is_planner' => $tour->isPlannedBy($person),
            'travelled' => in_array($person->id, $confirmed, true),
        ])->all();
    }
}
