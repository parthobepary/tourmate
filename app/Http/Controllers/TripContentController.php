<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Events\TripContentUpdated;
use App\Models\TourChecklistItem;
use App\Models\TourPlan;
use App\Models\TourTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The trip's board: the checklist the group ticks off and the jobs the
 * group claims.
 *
 * The *content* of a trip — the photos, the itinerary, the places — is
 * the planner's. The *doing* of it belongs to everyone on the trip, which
 * is why these endpoints are open to the accepted travellers as well as
 * to the planners.
 */
class TripContentController extends Controller
{
    /**
     * Tick a checklist item off, or put it back.
     */
    public function toggleChecklist(Request $request, TourPlan $tour, TourChecklistItem $item): RedirectResponse
    {
        $this->authorize('participate', $tour);

        abort_unless($item->tour_plan_id === $tour->id, 404);

        $item->update([
            'is_done' => ! $item->is_done,
            'done_by' => $item->is_done ? null : $request->user()->id,
        ]);

        $this->broadcastChecklist($tour);

        return back();
    }

    /**
     * Claim a task, release it, or tick it off.
     */
    public function updateTask(Request $request, TourPlan $tour, TourTask $task): RedirectResponse
    {
        $this->authorize('participate', $tour);

        abort_unless($task->tour_plan_id === $tour->id, 404);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'is_done' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        // Two people can tap "Claim" at the same moment. The first write
        // wins; the second is refused rather than silently overwriting.
        DB::transaction(function () use ($task, $tour, $validated, $user): void {
            $locked = TourTask::query()->lockForUpdate()->findOrFail($task->id);

            $claiming = array_key_exists('assigned_to', $validated)
                && $validated['assigned_to'] !== null
                && (int) $validated['assigned_to'] === $user->id;

            if ($locked->assigned_to !== null
                && (int) $locked->assigned_to !== $user->id
                && $claiming) {
                abort(403, 'Somebody else has already claimed this task.');
            }

            $values = [];

            if (array_key_exists('assigned_to', $validated)) {
                // An assignee who is not on this trip is not a real
                // assignee. A browser can send any user id.
                $values['assigned_to'] = $this->validAssignee($tour, $validated['assigned_to']);
            }

            if (array_key_exists('is_done', $validated)) {
                $values['is_done'] = (bool) $validated['is_done'];
            }

            $locked->update($values);
        });

        $this->broadcastTasks($tour);

        return back();
    }

    /**
     * Whether a person may be given a job on this trip.
     *
     * The planners and the accepted travellers can be. Anyone else is
     * turned away, so a stray id cannot end up on the board.
     */
    private function validAssignee(TourPlan $tour, mixed $userId): ?int
    {
        if ($userId === null) {
            return null;
        }

        $userId = (int) $userId;

        if ($userId === $tour->user_id) {
            return $userId;
        }

        // The planners and the accepted travellers, in one question. A
        // browser can send any user id, so both lists have to be checked.
        $onTrip = $tour->planners()->where('users.id', $userId)->exists()
            || $tour->members()->where('users.id', $userId)->exists();

        return $onTrip ? $userId : null;
    }

    /**
     * Tell the trip's channel that the checklist has changed.
     */
    private function broadcastChecklist(TourPlan $tour): void
    {
        $tour->loadMissing('checklistItems.doneBy:id,uuid,name,avatar');

        (new BroadcastToRoom())->handle(new TripContentUpdated(
            $tour,
            'checklist',
            $tour->checklistItems->map(fn (TourChecklistItem $item): array => $item->toListArray())->all(),
        ));
    }

    /**
     * Tell the trip's channel that the jobs have changed.
     */
    private function broadcastTasks(TourPlan $tour): void
    {
        $tour->loadMissing('tasks.assignee:id,uuid,name,avatar');

        (new BroadcastToRoom())->handle(new TripContentUpdated(
            $tour,
            'tasks',
            $tour->tasks->map(fn (TourTask $task): array => $task->toListArray())->all(),
        ));
    }
}
