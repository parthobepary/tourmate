<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\Notify;
use App\Actions\RecordNotification;
use App\Events\SosAlertRaised;
use App\Models\SosAlert;
use App\Models\TourPlan;
use App\Models\User;
use App\Support\EmergencyResources;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The help button.
 *
 * **This does not contact anybody outside the app.** There is no
 * integration with an emergency service, no call is placed and no
 * message is sent to a phone number. What it does is tell the
 * people the traveller named — the people on their trip — that they
 * have asked for help, and it says so on the page in those words.
 *
 * The distinction matters and the whole design is built around it:
 *
 * - The alert is a **message inside the app**, not a dispatch. The
 *   page says: this has not called anybody, and if you are in danger
 *   call the emergency number yourself.
 * - The people who are told are **named one by one** and are checked
 *   to be on the trip.
 * - The traveller's own **emergency contacts** go with the message,
 *   because a person in trouble needs a number to try, not just a
 *   notification that needs a phone of its own.
 * - The alert is **kept**, so the person who pressed the button can
 *   come back and see that it happened and who was told.
 */
class SosController extends Controller
{
    /**
     * Ask the group for help.
     */
    public function store(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('participate', $tour);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            // The people who are to be told.
            'recipients' => ['required', 'array', 'min:1', 'max:20'],
            'recipients.*' => ['integer', 'distinct'],
        ]);

        $user = $request->user();

        $recipients = $this->allowedRecipients($tour, $validated['recipients']);

        if ($recipients === []) {
            return back()->with('error', 'Choose at least one person on the trip to tell.');
        }

        $alert = DB::transaction(function () use ($tour, $user, $validated, $recipients): \App\Models\SosAlert {
            $alert = $tour->sosAlerts()->create([
                'user_id' => $user->id,
                'note' => $validated['note'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
            ]);

            $alert->recipients()->sync($recipients);

            return $alert;
        });

        // Tell the people who were named. The alert is already saved,
        // so a websocket that is down does not undo it.
        $this->notifyRecipients($tour, $alert, $recipients);

        return back()->with('status', 'Your group has been told. This has not called anybody — if you are in danger, call the emergency number yourself.');
    }

    /**
     * Say you are safe again.
     */
    public function resolve(Request $request, TourPlan $tour): RedirectResponse
    {
        $this->authorize('participate', $tour);

        $alert = $tour->sosAlerts()
            ->where('user_id', $request->user()->id)
            ->whereNull('resolved_at')
            ->latest('created_at')
            ->first();

        if ($alert === null) {
            return back()->with('error', 'There is no alert of yours to stand down.');
        }

        $alert->update(['resolved_at' => now()]);

        return back()->with('success', 'The alert has been stood down.');
    }

    /**
     * The alerts on a trip.
     *
     * This is the trip's help page. It says, in the same words as the
     * button, that nothing outside the app is contacted — because a
     * person reading this page is exactly the person who needs to know
     * before they press it.
     */
    public function index(Request $request, TourPlan $tour): Response
    {
        $this->authorize('participate', $tour);

        $alerts = $tour->sosAlerts()
            ->with(['user:id,uuid,name,avatar', 'recipients:id,uuid,name'])
            ->limit(20)
            ->get();

        return Inertia::render('Safety/Sos', [
            'tour' => $tour->toShowArray(),
            'alerts' => $alerts
                ->map(fn (SosAlert $alert): array => $alert->toSummaryArray())
                ->all(),
            // The people the traveller may name. The same set the
            // controller checks against.
            'people' => $tour->plannerUsers()
                ->concat($tour->members()->get())
                ->unique('id')
                ->map(fn (User $person): array => $person->toSummaryArray())
                ->values()
                ->all(),
            // The numbers to call, because the person reading this page
            // is probably about to need them.
            'resources' => EmergencyResources::forDestination($tour->destination),
        ]);
    }

    /**
     * Tell the people who were named that somebody needs help.
     *
     * @param  list<int>  $recipients
     */
    private function notifyRecipients(TourPlan $tour, \App\Models\SosAlert $alert, array $recipients): void
    {
        foreach ($recipients as $id) {
            $recipient = User::query()->find($id);

            if ($recipient === null) {
                continue;
            }

            (new BroadcastToRoom())->handle(new SosAlertRaised($tour, $alert, $recipient));

            // And it is written down, so somebody who closed the tab
            // still finds out. The message says somebody needs help and
            // carries the emergency numbers — never the note, which may
            // hold details the reader should not have.
            (new Notify(app(RecordNotification::class)))->sosRaised(
                $alert,
                $recipient,
                $this->recipientBody($tour, $alert),
                route('tours.sos.index', $tour),
            );
        }
    }

    /**
     * The sentence a recipient reads.
     *
     * It names the person, the trip and the emergency numbers for the
     * destination — because a person in trouble needs a number to try,
     * not only a notification that needs a phone of its own. The
     * traveller's own note is **not** in here: it may hold details the
     * reader should not have, and the page behind the link is where it
     * lives.
     */
    private function recipientBody(TourPlan $tour, SosAlert $alert): string
    {
        $resources = EmergencyResources::forDestination($tour->destination);

        // `forDestination()` returns an array, so the emergency list is
        // read out of it rather than off it.
        $numbers = collect($resources['emergency'] ?? [])
            ->pluck('number')
            ->filter()
            ->unique()
            ->take(2)
            ->implode(', ');

        $body = $alert->user->name.' needs help on '.$tour->title.'.';

        if ($numbers !== '') {
            $body .= ' Emergency: '.$numbers.'.';
        }

        return $body;
    }

    /**
     * The people on the trip who may be told.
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
