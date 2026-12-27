<?php

namespace App\Http\Controllers;

use App\Models\SafetyCheckin;
use App\Models\TourPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Did you get there?"
 *
 * A check-in is somebody saying they are safe. It is one tap, because
 * the whole point is that it has to work when somebody is tired and
 * walking in the dark.
 *
 * There are three answers and the middle one matters: a traveller can
 * say they have a problem without saying they are in danger. A trip
 * that has been told somebody has a problem is a trip that should
 * ask.
 */
class SafetyCheckinController extends Controller
{
    /**
     * Say that you are safe, or that you are not.
     */
    public function store(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('participate', $tour);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', SafetyCheckin::STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
            // The position is optional and is not part of what
            // everybody sees. A check-in says "I am safe"; where the
            // person was standing is their own business.
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $tour->safetyCheckins()->create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        $message = match ($validated['status']) {
            SafetyCheckin::STATUS_SAFE => 'You have checked in. The group can see that you are safe.',
            SafetyCheckin::STATUS_PROBLEM => 'You have said you have a problem. The group can see it.',
            default => 'You have asked for help. The group can see it.',
        };

        return back()->with('success', $message);
    }

    /**
     * The check-ins on a trip.
     *
     * The last check-in of each person is what matters, so that is
     * what is returned — a list of people and how they last said they
     * were.
     */
    public function index(Request $request, TourPlan $tour): array
    {
        $this->authorize('participate', $tour);

        // The latest check-in of each person, and only that one. The
        // history is not shown: what the page is for is "who has
        // said they are safe", not the story of when they said it.
        $checkins = SafetyCheckin::query()
            ->where('tour_plan_id', $tour->id)
            ->with('user:id,uuid,name,avatar')
            ->orderByDesc('created_at')
            ->get()
            ->unique(fn (SafetyCheckin $checkin): int => $checkin->user_id)
            ->values();

        return [
            'checkins' => $checkins
                ->map(fn (SafetyCheckin $checkin): array => $checkin->toSummaryArray())
                ->all(),
        ];
    }
}
