<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\Notify;
use App\Actions\RecordNotification;
use App\Events\TripContentUpdated;
use App\Events\TripPollCreated;
use App\Events\TripPollClosed;
use App\Models\TourPoll;
use App\Models\TourPollOption;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The questions put to the group on a trip.
 *
 * A poll is trip *content* — only the planners may put one to the group
 * — but voting on it is something everybody on the trip does, so the
 * accepted travellers may vote too.
 */
class TripPollController extends Controller
{
    /**
     * Put a question to the group.
     */
    public function store(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', Rule::in(TourPoll::CATEGORIES)],
            'type' => ['nullable', 'string', Rule::in([TourPoll::TYPE_SINGLE, TourPoll::TYPE_MULTIPLE])],
            'is_anonymous' => ['nullable', 'boolean'],
            'closes_at' => ['nullable', 'date', 'after:now'],
            'options' => ['required', 'array', 'min:2', 'max:10'],
            'options.*.label' => ['required', 'string', 'max:120'],
            'options.*.note' => ['nullable', 'string', 'max:300'],
        ]);

        $labels = collect($validated['options'])
            ->pluck('label')
            ->map(fn (string $label): string => trim($label))
            // The same answer twice is one answer, not two.
            ->unique()
            ->values();

        if ($labels->count() < 2) {
            return back()->with('error', 'A poll needs at least two different answers.');
        }

        $poll = $tour->polls()->create([
            'created_by' => $request->user()->id,
            'question' => $validated['question'],
            'category' => $validated['category'] ?? 'general',
            'type' => $validated['type'] ?? TourPoll::TYPE_SINGLE,
            'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
            'closes_at' => $validated['closes_at'] ?? null,
        ]);

        foreach ($validated['options'] as $index => $option) {
            $poll->options()->create([
                'label' => trim($option['label']),
                'note' => $option['note'] ?? null,
                'position' => $index,
            ]);
        }

        $poll->load(['options', 'votes', 'creator']);

        // Everybody on the trip is told there is a question waiting.
        $this->notifyMembers($tour, $poll);

        $this->broadcastPolls($tour);

        return back()->with('status', 'The poll is open.');
    }

    /**
     * Cast a vote.
     *
     * A single-choice poll takes one answer per person: tapping the
     * answer you already hold takes it back. A multiple-choice poll lets
     * a person hold several answers, and tapping one of them takes it
     * back as well.
     */
    public function vote(Request $request, TourPlan $tour, TourPoll $poll): JsonResponse
    {
        $this->authorize('participate', $tour);

        abort_unless($poll->tour_plan_id === $tour->id, 404);

        $validated = $request->validate([
            'option_id' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        $result = DB::transaction(function () use ($poll, $validated, $user): array {
            $locked = TourPoll::query()->lockForUpdate()->findOrFail($poll->id);

            if (! $locked->isOpen()) {
                return ['error' => 'This poll is closed.', 'status' => 409];
            }

            $option = TourPollOption::query()
                ->where('tour_poll_id', $locked->id)
                ->find($validated['option_id']);

            if ($option === null) {
                abort(404);
            }

            $held = $locked->votes()
                ->where('user_id', $user->id)
                ->where('tour_poll_option_id', $option->id)
                ->exists();

            if ($held) {
                // Tapping the answer you already hold gives it back.
                $locked->votes()
                    ->where('user_id', $user->id)
                    ->where('tour_poll_option_id', $option->id)
                    ->delete();

                return ['released' => true];
            }

            // A single-choice poll accepts one answer per person, so a
            // second answer takes the first one back.
            if ($locked->type === TourPoll::TYPE_SINGLE) {
                $locked->votes()->where('user_id', $user->id)->delete();
            }

            $locked->votes()->create([
                'tour_poll_option_id' => $option->id,
                'user_id' => $user->id,
            ]);

            return ['released' => false];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['status']);
        }

        $poll->refresh()->load(['options', 'votes', 'creator']);

        $this->broadcastPolls($tour);

        return response()->json([
            'poll' => $poll->toReaderArray($user),
        ]);
    }

    /**
     * Close a poll, reopen it, and optionally record the decision the
     * group made.
     *
     * Only the planners may close a poll, and only the planners may ask
     * one in the first place.
     *
     * A poll that is already closed is reopened rather than closed again,
     * so the button on the screen does what it says.
     */
    public function close(Request $request, TourPlan $tour, TourPoll $poll): RedirectResponse
    {
        $this->authorize('update', $tour);

        abort_unless($poll->tour_plan_id === $tour->id, 404);

        $validated = $request->validate([
            'decided_option_id' => ['nullable', 'integer'],
        ]);

        $decided = null;

        if (! empty($validated['decided_option_id'])) {
            $decided = TourPollOption::query()
                ->where('tour_poll_id', $poll->id)
                ->find($validated['decided_option_id']);

            // An option from another poll is not an answer to this one.
            if ($decided === null) {
                return back()->with('error', 'That answer is not part of this poll.');
            }
        }

        // A poll that was closed by hand is reopened. A poll whose
        // deadline has passed stays closed — the deadline was the
        // group's own promise, and reopening it would break it.
        $reopening = $poll->closed_at !== null
            && $poll->closes_at === null
            && $decided === null
            && empty($validated['decided_option_id']);

        if ($reopening) {
            $poll->update([
                'closed_at' => null,
                'decided_option_id' => null,
            ]);

            $poll->refresh()->load(['options', 'votes', 'creator']);

            $this->broadcastPolls($tour);

            return back()->with('status', 'The poll is open again.');
        }

        $poll->update([
            'closed_at' => now(),
            'decided_option_id' => $decided?->id,
        ]);

        $poll->load(['options', 'votes', 'creator']);

        // Everybody on the trip is told the question is settled.
        $this->notifyMembers($tour, $poll, closed: true);

        (new BroadcastToRoom())->handle(new TripPollClosed($poll));

        $this->broadcastPolls($tour);

        return back()->with('status', 'The poll is closed.');
    }

    /**
     * Remove a poll outright.
     *
     * Closing a poll keeps the record — the group can see what was
     * decided. Removing one throws it away, so it is the planner's
     * call alone.
     */
    public function destroy(TourPlan $tour, TourPoll $poll): RedirectResponse
    {
        $this->authorize('update', $tour);

        abort_unless($poll->tour_plan_id === $tour->id, 404);

        $poll->votes()->delete();
        $poll->options()->delete();
        $poll->delete();

        $this->broadcastPolls($tour);

        return back()->with('status', 'The poll is removed.');
    }

    /**
     * Tell everybody on the trip's channel that the polls have changed.
     */
    private function broadcastPolls(TourPlan $tour): void
    {
        $tour->loadMissing('polls.options', 'polls.votes', 'polls.creator');

        (new BroadcastToRoom())->handle(new TripContentUpdated(
            $tour,
            'polls',
            $tour->polls->map(fn (TourPoll $poll): array => $poll->toListArray())->all(),
        ));
    }

    /**
     * Tell each member of the trip that a question is waiting, or that
     * it has been settled.
     *
     * The notification goes to the person's own channel, so it reaches
     * the bell rather than the trip's board.
     */
    private function notifyMembers(TourPlan $tour, TourPoll $poll, bool $closed = false): void
    {
        $creator = $poll->creator;

        $ids = $tour->members()->pluck('users.id')
            ->push($tour->user_id)
            ->merge($tour->planners()->pluck('users.id'))
            ->unique()
            ->reject(fn (int $id): bool => $id === $poll->created_by)
            ->values();

        foreach ($ids as $id) {
            $member = User::query()->find($id);

            if ($member === null) {
                continue;
            }

            (new BroadcastToRoom())->handle(new TripPollCreated($poll, $member, $closed));

            // And it is written down, so it survives a refresh.
            (new Notify(app(RecordNotification::class)))->pollCreated($poll, $member, $closed);
        }

        unset($creator);
    }
}
