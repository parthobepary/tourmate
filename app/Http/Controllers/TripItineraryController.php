<?php

namespace App\Http\Controllers;

use App\Actions\DraftItinerary;
use App\Events\TripContentUpdated;
use App\Http\Requests\ItineraryCommentRequest;
use App\Http\Requests\ItineraryStopRequest;
use App\Models\ItineraryComment;
use App\Models\ItineraryStop;
use App\Models\TourItineraryDay;
use App\Models\TourPlan;
use App\Models\TripExpense;
use App\Models\User;
use App\Support\BudgetComparison;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A trip's plan: the day-by-day itinerary, the stops inside each day,
 * the budget the group expects and the remarks on it.
 *
 * The plan is trip *content*, so it belongs to the planners — the owner
 * and the co-planners. The remarks are open to everyone on the trip,
 * because talking about the plan is something the whole group does.
 */
class TripItineraryController extends Controller
{
    /**
     * The trip's plan page.
     */
    public function index(Request $request, TourPlan $tour): Response
    {
        $this->authorize('participate', $tour);

        $currency = $tour->currency ?: Money::DEFAULT_CURRENCY;

        $tour->load([
            'itineraryDays.stops',
            'budgetEstimates',
            'itineraryComments.user:id,uuid,name,avatar',
        ]);

        // The group's actual spending, so the budget page can put the
        // plan next to the record. The two are compared, never merged.
        $expenses = TripExpense::query()
            ->where('tour_plan_id', $tour->id)
            ->get();

        $budget = BudgetComparison::make(
            $tour->budgetEstimates,
            $expenses,
            $currency,
            $this->groupSize($tour),
        );

        return Inertia::render('TripItinerary/Index', [
            'tour' => [
                'id' => $tour->id,
                'slug' => $tour->slug,
                'title' => $tour->title,
                'destination' => $tour->destination,
                'currency' => $currency,
                'start_date' => $tour->start_date?->toDateString(),
                'end_date' => $tour->end_date?->toDateString(),
            ],
            'itinerary' => $tour->itineraryDays
                ->map(fn (TourItineraryDay $day): array => $day->toListArray($currency))
                ->all(),
            'budget' => $budget->toArray(),
            'comments' => $tour->itineraryComments
                ->sortBy('created_at')
                ->map(fn (ItineraryComment $comment): array => $comment->toListArray())
                ->all(),
            'categories' => ItineraryStop::CATEGORIES,
            // How many of the currency's small unit make one whole one.
            // The amounts are stored in the small unit, but a person
            // types whole amounts, so the form needs to know the scale.
            'scale' => Money::scale($currency),
            'can_edit' => $request->user()?->can('update', $tour) ?? false,
        ]);
    }

    /**
     * Add a stop to a day.
     */
    public function storeStop(
        ItineraryStopRequest $request,
        TourPlan $tour,
        TourItineraryDay $day,
    ): RedirectResponse {
        $this->authorize('update', $tour);

        abort_unless($day->tour_plan_id === $tour->id, 404);

        $day->stops()->create([
            ...$request->stopData(),
            'position' => $day->stops()->count(),
        ]);

        $this->broadcastItinerary($tour);

        return back()->with('success', 'The stop was added.');
    }

    /**
     * Change a stop.
     */
    public function updateStop(
        ItineraryStopRequest $request,
        TourPlan $tour,
        ItineraryStop $stop,
    ): RedirectResponse {
        $this->authorize('update', $tour);

        abort_unless($this->stopBelongsToTour($stop, $tour), 404);

        $stop->update($request->stopData());

        $this->broadcastItinerary($tour);

        return back()->with('success', 'The stop was updated.');
    }

    /**
     * Remove a stop.
     */
    public function destroyStop(TourPlan $tour, ItineraryStop $stop): RedirectResponse
    {
        $this->authorize('update', $tour);

        abort_unless($this->stopBelongsToTour($stop, $tour), 404);

        $stop->delete();

        $this->broadcastItinerary($tour);

        return back()->with('success', 'The stop was removed.');
    }

    /**
     * Move a stop up or down within its day.
     *
     * The order is stored as a position on each stop, so moving one is
     * a matter of swapping the two positions. The whole list is renumbered
     * afterwards, so the positions stay dense and a later move has
     * something to swap with.
     */
    public function moveStop(Request $request, TourPlan $tour, ItineraryStop $stop): RedirectResponse
    {
        $this->authorize('update', $tour);

        abort_unless($this->stopBelongsToTour($stop, $tour), 404);

        $direction = $request->input('direction') === 'up' ? -1 : 1;

        $stops = $stop->tourItineraryDay->stops()->get();

        $index = $stops->search(fn (ItineraryStop $item): bool => $item->id === $stop->id);

        if ($index === false) {
            abort(404);
        }

        $target = $index + $direction;

        // A stop at the top or the bottom has nowhere to go. That is not
        // an error — it is the end of the list.
        if ($target < 0 || $target >= $stops->count()) {
            return back();
        }

        DB::transaction(function () use ($stops, $index, $target): void {
            $ordered = $stops->values()->all();

            $moved = $ordered[$index];
            $swapped = $ordered[$target];

            $moved->update(['position' => $target]);
            $swapped->update(['position' => $index]);
        });

        $this->broadcastItinerary($tour);

        return back();
    }

    /**
     * Add a remark or a suggestion.
     */
    public function storeComment(
        ItineraryCommentRequest $request,
        TourPlan $tour,
    ): RedirectResponse {
        $this->authorize('participate', $tour);

        $data = $request->commentData();

        // The day and the stop come from the browser, so the server
        // checks that they belong to this trip. A comment on somebody
        // else's day would be a way of reading another trip.
        $day = $this->ownDay($tour, $data['tour_itinerary_day_id'] ?? null);
        $stop = $this->ownStop($tour, $data['itinerary_stop_id'] ?? null);

        $tour->itineraryComments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_suggestion' => $data['is_suggestion'] ?? false,
            'tour_itinerary_day_id' => $day?->id,
            'itinerary_stop_id' => $stop?->id,
        ]);

        return back()->with('success', 'Your note was added.');
    }

    /**
     * Mark a suggestion as dealt with, or put it back.
     */
    public function resolveComment(Request $request, TourPlan $tour, ItineraryComment $comment): RedirectResponse
    {
        // Only the planner can close a suggestion — a remark is anybody's,
        // but deciding it has been acted on is the planner's call.
        $this->authorize('update', $tour);

        abort_unless($comment->tour_plan_id === $tour->id, 404);

        $comment->update(['is_resolved' => $request->boolean('is_resolved')]);

        return back();
    }

    /**
     * Remove a remark.
     *
     * The person who wrote it, or the planner, may remove it.
     */
    public function destroyComment(Request $request, TourPlan $tour, ItineraryComment $comment): RedirectResponse
    {
        $this->authorize('participate', $tour);

        abort_unless($comment->tour_plan_id === $tour->id, 404);

        $mine = $comment->user_id === $request->user()->id;

        if (! $mine && ! $request->user()->can('update', $tour)) {
            abort(403, 'You can only remove your own notes.');
        }

        $comment->delete();

        return back();
    }

    /**
     * Save a budget estimate.
     *
     * The estimate is the group's own figure. It is kept apart from the
     * money the trip has actually spent — the whole point of the budget
     * page is to see the two side by side.
     */
    public function saveEstimate(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(ItineraryStop::CATEGORIES)],
            'estimated_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'is_per_person' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $tour->budgetEstimates()->updateOrCreate(
            ['category' => $validated['category']],
            [
                'estimated_amount' => $validated['estimated_amount'] ?? 0,
                'is_per_person' => (bool) ($validated['is_per_person'] ?? false),
                'note' => $validated['note'] ?? null,
            ],
        );

        return back()->with('success', 'The budget was updated.');
    }

    /**
     * Remove a budget estimate.
     */
    public function destroyEstimate(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(ItineraryStop::CATEGORIES)],
        ]);

        $tour->budgetEstimates()
            ->where('category', $validated['category'])
            ->delete();

        return back();
    }

    /**
     * Ask the assistant for a draft of the plan.
     *
     * The answer comes back as a proposal. Nothing is saved — the user
     * reads it, edits it and confirms it, and only then does it reach
     * the database.
     */
    public function suggest(Request $request, TourPlan $tour, DraftItinerary $draft): JsonResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'preferences' => ['nullable', 'string', 'max:1000'],
        ]);

        $preferences = [];

        if (! empty($validated['preferences'])) {
            $preferences['what_they_want'] = $validated['preferences'];
        }

        $result = $draft->handle($tour, $preferences);

        return response()->json($result);
    }

    /**
     * Hand a draft to the composer.
     *
     * The draft is held in the session for one request, and the edit
     * page picks it up. Nothing is written to the trip — the draft
     * only becomes the plan when the user saves the form.
     */
    public function keepDraft(Request $request, TourPlan $tour): JsonResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'days' => ['nullable', 'array', 'max:30'],
            'days.*.title' => ['nullable', 'string', 'max:200'],
            'days.*.day_number' => ['nullable', 'integer', 'between:1,60'],
            'days.*.description' => ['nullable', 'string', 'max:1000'],
            'days.*.place' => ['nullable', 'string', 'max:200'],
            'days.*.stops' => ['nullable', 'array', 'max:40'],
            'days.*.stops.*.title' => ['nullable', 'string', 'max:200'],
            'days.*.stops.*.place' => ['nullable', 'string', 'max:200'],
            'days.*.stops.*.starts_at' => ['nullable', 'string', 'max:5'],
            'days.*.stops.*.ends_at' => ['nullable', 'string', 'max:5'],
            'days.*.stops.*.duration_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'days.*.stops.*.note' => ['nullable', 'string', 'max:1000'],
            'days.*.stops.*.estimated_cost' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'days.*.stops.*.category' => ['nullable', 'string', Rule::in(ItineraryStop::CATEGORIES)],
            'budget' => ['nullable', 'array', 'max:6'],
            'budget.*.category' => ['nullable', 'string', Rule::in(ItineraryStop::CATEGORIES)],
            'budget.*.estimated_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'budget.*.is_per_person' => ['nullable', 'boolean'],
            'budget.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        session()->put('itinerary_draft', [
            'tour' => $tour->id,
            'days' => $validated['days'] ?? [],
            'budget' => $validated['budget'] ?? [],
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * Whether the stop belongs to this trip.
     */
    private function stopBelongsToTour(ItineraryStop $stop, TourPlan $tour): bool
    {
        return $stop->tourItineraryDay()->where('tour_plan_id', $tour->id)->exists();
    }

    /**
     * A day of this trip, or nothing.
     */
    private function ownDay(TourPlan $tour, mixed $dayId): ?TourItineraryDay
    {
        if ($dayId === null) {
            return null;
        }

        return $tour->itineraryDays()->whereKey((int) $dayId)->first();
    }

    /**
     * A stop of this trip, or nothing.
     */
    private function ownStop(TourPlan $tour, mixed $stopId): ?ItineraryStop
    {
        if ($stopId === null) {
            return null;
        }

        $stop = ItineraryStop::query()->find((int) $stopId);

        if ($stop === null) {
            return null;
        }

        return $this->stopBelongsToTour($stop, $tour) ? $stop : null;
    }

    /**
     * How many people the trip's budget is for.
     *
     * The owner is going, and so is every traveller who has been
     * accepted. A trip with nobody else on it is a trip of one.
     */
    private function groupSize(TourPlan $tour): int
    {
        return 1 + $tour->acceptedInterests()->count();
    }

    /**
     * Tell the trip's channel that the plan has changed.
     */
    private function broadcastItinerary(TourPlan $tour): void
    {
        $tour->loadMissing('itineraryDays.stops');

        (new \App\Actions\BroadcastToRoom())->handle(new TripContentUpdated(
            $tour,
            'itinerary',
            $tour->itineraryDays
                ->map(fn (TourItineraryDay $day): array => $day->toListArray($tour->currency ?: Money::DEFAULT_CURRENCY))
                ->all(),
        ));
    }
}
