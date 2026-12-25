<?php

namespace App\Http\Controllers;

use App\Http\Requests\TripContributionRequest;
use App\Models\TourPlan;
use App\Models\TripContribution;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;

/**
 * A trip's common fund — the jomar khata.
 *
 * An expense is money going out; a contribution is money coming in.
 * Both are the trip's own business, so the gate is the same one the
 * expenses use: `TourPlanPolicy::participate`.
 *
 * There is no separate treasurer role. Anybody on the trip may write a
 * row, and every row records who wrote it, which is what makes a shared
 * book worth keeping.
 */
class TripContributionController extends Controller
{
    /**
     * Record money put into the fund.
     */
    public function store(TripContributionRequest $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('participate', $tour);

        $data = $request->contributionData();

        if (! $this->isOnTrip($tour, (int) $data['user_id'])) {
            return back()->with('error', 'That person is not on this trip.');
        }

        TripContribution::query()->create([
            ...$data,
            'tour_plan_id' => $tour->id,
            'recorded_by_id' => $request->user()->id,
            'currency' => $tour->currency ?: Money::DEFAULT_CURRENCY,
        ]);

        return back()->with('success', 'The contribution was recorded.');
    }

    /**
     * Correct a row in the fund.
     */
    public function update(
        TripContributionRequest $request,
        TourPlan $tour,
        TripContribution $contribution,
    ): RedirectResponse {
        $this->authorize('participate', $tour);

        abort_unless($contribution->tour_plan_id === $tour->id, 404);

        $data = $request->contributionData();

        if (! $this->isOnTrip($tour, (int) $data['user_id'])) {
            return back()->with('error', 'That person is not on this trip.');
        }

        $contribution->update($data);

        return back()->with('success', 'The contribution was updated.');
    }

    /**
     * Strike a row from the fund.
     */
    public function destroy(TourPlan $tour, TripContribution $contribution): RedirectResponse
    {
        $this->authorize('participate', $tour);

        abort_unless($contribution->tour_plan_id === $tour->id, 404);

        $contribution->delete();

        return back()->with('success', 'The contribution was removed.');
    }

    /**
     * Whether somebody is actually on this trip.
     *
     * The id comes from the browser, so it is checked against the
     * people on the trip rather than trusted. Crediting a stranger
     * into the fund would put a number in the book that nobody can
     * account for.
     */
    private function isOnTrip(TourPlan $tour, int $userId): bool
    {
        if ($userId === (int) $tour->user_id) {
            return true;
        }

        return $tour->members()->where('users.id', $userId)->exists()
            || $tour->planners()->where('users.id', $userId)->exists();
    }
}
