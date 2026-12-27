<?php

namespace App\Http\Controllers;

use App\Actions\CheckPlanLimit;
use App\Actions\StartConversation;
use App\Actions\StoreTourCover;
use App\Actions\StoreTourPhoto;
use App\Actions\SyncTourContent;
use App\Http\Requests\TourPlanRequest;
use App\Models\Interest;
use App\Models\ItineraryStop;
use App\Models\LocationShare;
use App\Models\SafetyCheckin;
use App\Models\SosAlert;
use App\Models\TourPlan;
use App\Models\TourPoll;
use App\Models\User;
use App\Support\EmergencyResources;
use App\Support\Money;
use App\Support\TourFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class TourPlanController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = TourFilters::fromRequest($request);

        $viewer = $request->user();

        // Only the trips the reader may find. The rule is applied in the
        // query, so a trip that should not be seen never reaches the
        // page — not through a count, a search result or a pagination
        // total either.
        $trips = TourPlan::query()
            ->visibleTo($viewer)
            ->tap(fn (Builder $query) => $filters->apply($query))
            ->forListing()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('TourPlans/Index', [
            'trips' => $trips,
            'filters' => $filters->toArray(),
            'destinations' => TourFilters::destinations(),
            'tripTypes' => TourPlan::typeLabels(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('TourPlans/Create', [
            'statuses' => TourPlan::STATUSES,
            'currencies' => Money::currencies(),
            'categories' => ItineraryStop::CATEGORIES,
            'scales' => Money::SCALES,
            'visibilities' => TourPlan::VISIBILITIES,
            'tripTypes' => TourPlan::typeLabels(),
        ]);
    }

    public function store(
        TourPlanRequest $request,
        StoreTourCover $storeCover,
        StoreTourPhoto $storePhoto,
        SyncTourContent $syncContent,
        StartConversation $startConversation,
        CheckPlanLimit $checkLimit,
    ): RedirectResponse {
        // The plan's limit on trips, checked on the server before
        // anything is written. A refused request leaves no half-made
        // trip behind.
        $trips = $request->user()->tourPlans()->count();

        if (! $checkLimit->allows($request->user(), 'trips', $trips)) {
            return back()->with('error', $checkLimit->message($request->user(), 'trips', $trips));
        }

        $data = $request->tripData();

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $storeCover($request->file('cover_image'));
        }

        $tourPlan = $request->user()->tourPlans()->create([
            ...$data,
            'slug' => TourPlan::makeSlug($data['title']),
        ]);

        // The trip's checklist, itinerary, places and tasks.
        $syncContent($tourPlan, $request->validated());

        // The gallery.
        $this->storePhotos($request, $tourPlan, $storePhoto, $checkLimit);

        // The trip gets its group chat straight away, so the planner can
        // start talking to the travellers as they are accepted.
        $startConversation->forTrip($tourPlan);

        return Redirect::route('tours.show', $tourPlan->slug);
    }

    public function show(Request $request, TourPlan $tour): Response
    {
        $user = $request->user();

        // A trip the reader may not find is a 404, not a 403. A 403
        // would tell them the trip exists, and the point of keeping it
        // out of the list is that they cannot reach it at all.
        abort_unless($tour->isVisibleTo($user), 404);

        $tour->load([
            'user:id,uuid,name,avatar,city,bio',
            'photos',
            'checklistItems.doneBy:id,uuid,name,avatar',
            'itineraryDays.stops',
            'places',
            'accommodations.listing.provider',
            'tasks.assignee:id,uuid,name,avatar',
            'planners:id,uuid,name,avatar',
            'polls.options',
            'polls.votes',
            'polls.creator:id,uuid,name,avatar',
        ]);

        // Every interest on the trip, read once. The page needs the
        // accepted travellers, the pending count and the reader's own
        // application, and each of those is a question about the same
        // rows. The relation is loaded so the trip's own seat and
        // application checks read it rather than asking again.
        $tour->load('interests');

        $interests = $tour->interests;

        // The accepted count is set on the model so the trip's seat count
        // does not run a second query for it.
        $tour->setAttribute('accepted_count', $interests
            ->where('status', Interest::STATUS_ACCEPTED)
            ->count());

        $pendingCount = $interests
            ->where('status', Interest::STATUS_PENDING)
            ->count();

        $myInterest = $user
            ? $interests->firstWhere('user_id', $user->id)
            : null;

        // The accepted travellers, shown publicly on the trip. Their rows
        // come from the users the interests point at, so the page reads
        // the people rather than joining the pivot a second time.
        $acceptedIds = $interests
            ->where('status', Interest::STATUS_ACCEPTED)
            ->pluck('user_id');

        $acceptedMembers = User::query()
            ->whereIn('id', $acceptedIds)
            ->get(['id', 'uuid', 'name', 'avatar', 'city']);

        $members = $acceptedMembers->map(fn (User $member): array => [
            ...$member->toSummaryArray(),
            'city' => $member->city,
            'profile_url' => route('profile.show', $member),
        ]);

        return Inertia::render('TourPlans/Show', [
            'tour' => $tour->toShowArray(),
            'can_edit' => $user?->can('update', $tour) ?? false,
            'members' => $members,
            'pending_count' => $pendingCount,
            'my_interest' => $myInterest ? [
                'id' => $myInterest->id,
                'status' => $myInterest->status,
            ] : null,
            'can_apply' => $user ? $tour->canBeAppliedToBy($user) : false,
            'is_logged_in' => $user !== null,
            // A trip may be reported by anybody but its own planner.
            'can_report' => $user ? $user->can('report', $tour) : false,
            'photos' => $tour->photos->map(fn ($photo): array => $photo->toListArray())->all(),
            'checklist' => $tour->checklistItems->map(fn ($item): array => $item->toListArray())->all(),
            'itinerary' => $tour->itineraryDays->map(fn ($day): array => $day->toListArray())->all(),
            'places' => $tour->places->map(fn ($place): array => $place->toListArray())->all(),
            // The places the group is considering staying at. A
            // shortlist is **not** a booking, and the page says so.
            'accommodations' => $tour->accommodations
                ->map(fn ($entry): array => array_merge(
                    $entry->listing?->toSearchArray() ?? [],
                    ['shortlist_id' => $entry->id, 'note' => $entry->note],
                ))
                ->values()
                ->all(),
            'tasks' => $tour->tasks->map(fn ($task): array => $task->toListArray())->all(),
            'planners' => $tour->plannerUsers()->map(fn (User $planner): array => $planner->toSummaryArray())->all(),
            // The questions put to the group. Each one carries the
            // reader's own vote, so somebody can see what they picked
            // without the poll ever naming the others.
            'polls' => $tour->polls->map(
                fn (TourPoll $poll): array => $user
                    ? $poll->toReaderArray($user)
                    : $poll->toListArray(),
            )->all(),
            // The board — the checklist and the jobs — belongs to everyone
            // on the trip, not just to the planner.
            'can_participate' => $user ? $user->can('participate', $tour) : false,
            // ---- Closing the trip off ----------------------------------
            //
            // The planner says the trip happened and ticks who actually
            // travelled. Those ticks are what a traveller's standing is
            // counted from, so the list is only sent to somebody who may
            // write it.
            'completion' => [
                'is_complete' => $tour->isComplete(),
                'completed_at' => $tour->completed_at?->toDateString(),
                'has_started' => $tour->hasStarted(),
                'can_complete' => $user !== null
                    && $user->can('update', $tour)
                    && $tour->canBeCompletedBy($user),
                'travellers' => $user !== null && $user->can('update', $tour)
                    ? TripCompletionController::travellers($tour, $acceptedMembers)
                    : [],
                'travelled_count' => $tour->completions()->count(),
            ],
            // ---- Safety ------------------------------------------------
            //
            // Everything the safety panel needs, and nothing it does not.
            //
            // The positions are the sensitive part, so they are fetched
            // through the same rule the location controller uses: only
            // the shares the reader was named on, and only the ones
            // that are still running. The check is in the query, so a
            // position the reader may not see is never loaded and
            // cannot leak through a count or a direct link.
            'safety' => $this->safetyProps($tour, $user, $acceptedMembers),
        ]);
    }

    /**
     * The safety panel's props for a trip.
     *
     * @param  Collection<int, User>  $acceptedMembers
     * @return array<string, mixed>
     */
    private function safetyProps(TourPlan $tour, ?User $user, $acceptedMembers): array
    {
        // The people the safety tools may name. The planners and the
        // accepted travellers — the same set the location controller
        // checks against.
        //
        // The accepted travellers are the ones the page has already
        // read, so they are passed in rather than asked for again: the
        // interests table is read once, not twice.
        $people = $tour->plannerUsers()
            ->concat($acceptedMembers)
            ->unique('id')
            ->map(fn (User $person): array => [
                ...$person->toSummaryArray(),
                'profile_url' => route('profile.show', $person),
            ])
            ->values()
            ->all();

        if ($user === null) {
            return [
                'people' => $people,
                'resources' => EmergencyResources::forDestination($tour->destination),
                'my_share' => null,
                'visible_shares' => [],
                'checkins' => [],
                'alerts' => [],
            ];
        }

        // The reader's own share. The owner may see the full copy of
        // it, including who they told.
        $myShare = LocationShare::query()
            ->where('tour_plan_id', $tour->id)
            ->where('user_id', $user->id)
            ->with('recipients:id,uuid,name')
            ->first();

        // The shares the reader has been chosen to see. Both the
        // "am I on the list" check and the "is it still running" check
        // are in the query.
        $visibleShares = LocationShare::query()
            ->active()
            ->where('tour_plan_id', $tour->id)
            ->whereHas('recipients', fn ($query) => $query->where('users.id', $user->id))
            ->with('user:id,uuid,name,avatar')
            ->orderByDesc('updated_at')
            ->get();

        // The latest check-in of each person. The history is not shown:
        // the panel is for "who has said they are safe", not for when.
        $checkins = SafetyCheckin::query()
            ->where('tour_plan_id', $tour->id)
            ->with('user:id,uuid,name,avatar')
            ->orderByDesc('created_at')
            ->get()
            ->unique(fn (SafetyCheckin $checkin): int => $checkin->user_id)
            ->values();

        return [
            'people' => $people,
            'resources' => EmergencyResources::forDestination($tour->destination),
            'my_share' => $myShare?->toOwnerArray(),
            'visible_shares' => $visibleShares
                ->map(fn (LocationShare $share): array => $share->toViewerArray())
                ->all(),
            'checkins' => $checkins
                ->map(fn (SafetyCheckin $checkin): array => $checkin->toSummaryArray())
                ->all(),
            // The alerts on this trip. The note is included, because a
            // person told somebody needs help has to know what is
            // wrong — but the position is not, unless it was the
            // traveller who pressed the button.
            'alerts' => $tour->sosAlerts()
                ->with(['user:id,uuid,name,avatar', 'recipients:id,uuid,name'])
                ->limit(20)
                ->get()
                ->map(fn (SosAlert $alert): array => $alert->toSummaryArray())
                ->all(),
        ];
    }

    public function edit(TourPlan $tour): Response
    {
        $this->authorize('update', $tour);

        $tour->load([
            'photos',
            'checklistItems',
            'itineraryDays.stops',
            'places',
            'tasks',
            'planners',
            'budgetEstimates',
        ]);

        $content = $tour->toComposerArray();

        // A draft the assistant proposed, waiting to be edited. It is
        // held in the session for one request rather than in the URL —
        // a whole itinerary in a query string is enormous, and it would
        // sit in the browser's history.
        $draft = session('itinerary_draft');

        if (is_array($draft) && ($draft['tour'] ?? null) === $tour->id) {
            session()->forget('itinerary_draft');

            $content = $this->applyDraft($content, $draft);
        }

        return Inertia::render('TourPlans/Edit', [
            'tour' => $tour->toDetailArray(),
            'statuses' => TourPlan::STATUSES,
            'currencies' => Money::currencies(),
            'categories' => ItineraryStop::CATEGORIES,
            'scales' => Money::SCALES,
            'visibilities' => TourPlan::VISIBILITIES,
            'tripTypes' => TourPlan::typeLabels(),
            'content' => $content,
            'planners' => $tour->plannerUsers()
                ->map(fn (User $user): array => [...$user->toSummaryArray(), 'city' => $user->city])
                ->all(),
        ]);
    }

    /**
     * The composer's rows, with a draft laid over them.
     *
     * The draft replaces the days and the budget estimates, and leaves
     * the rest of the trip alone — a draft is a proposal about the
     * plan, not about the checklist or the photos.
     *
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    private function applyDraft(array $content, array $draft): array
    {
        $days = [];

        foreach ((array) ($draft['days'] ?? []) as $day) {
            if (! is_array($day)) {
                continue;
            }

            $stops = [];

            foreach ((array) ($day['stops'] ?? []) as $stop) {
                if (! is_array($stop)) {
                    continue;
                }

                $stops[] = [
                    'id' => null,
                    'title' => $stop['title'] ?? '',
                    'place' => $stop['place'] ?? null,
                    'starts_at' => $stop['starts_at'] ?? null,
                    'ends_at' => $stop['ends_at'] ?? null,
                    'duration_minutes' => $stop['duration_minutes'] ?? null,
                    'note' => $stop['note'] ?? null,
                    // The draft's amounts are in the currency's small
                    // unit, which is what the composer's rows hold too.
                    'estimated_cost' => $stop['estimated_cost'] ?? null,
                    'category' => $stop['category'] ?? 'other',
                ];
            }

            $days[] = [
                'id' => null,
                'day_number' => $day['day_number'] ?? (count($days) + 1),
                'title' => $day['title'] ?? '',
                'description' => $day['description'] ?? null,
                'place' => $day['place'] ?? null,
                'stops' => $stops,
            ];
        }

        $estimates = [];

        foreach ((array) ($draft['budget'] ?? []) as $line) {
            if (! is_array($line)) {
                continue;
            }

            $estimates[] = [
                'id' => null,
                'category' => $line['category'] ?? 'other',
                'estimated_amount' => $line['estimated_amount'] ?? null,
                'is_per_person' => (bool) ($line['is_per_person'] ?? false),
                'note' => $line['note'] ?? null,
            ];
        }

        return [
            ...$content,
            'itinerary' => $days,
            'budget_estimates' => $estimates,
        ];
    }

    public function update(
        TourPlanRequest $request,
        TourPlan $tour,
        StoreTourCover $storeCover,
        StoreTourPhoto $storePhoto,
        SyncTourContent $syncContent,
        CheckPlanLimit $checkLimit,
    ): RedirectResponse {
        $this->authorize('update', $tour);

        $data = $request->tripData();

        // The slug is part of the URL, so only regenerate it when the title
        // actually changed — otherwise shared links would break.
        if ($data['title'] !== $tour->title) {
            $data['slug'] = TourPlan::makeSlug($data['title']);
        }

        $tour->fill($data);

        if ($request->hasFile('cover_image')) {
            $tour->cover_image = $storeCover($request->file('cover_image'), $tour->cover_image);
        }

        $tour->save();

        $syncContent($tour, $request->validated());

        $this->storePhotos($request, $tour, $storePhoto, $checkLimit);

        return Redirect::route('tours.show', $tour->slug);
    }

    /**
     * Store the photos that came with the form.
     *
     * Only the photos the person took off are removed. The ones already
     * on the trip stay, and the new ones go after them.
     */
    private function storePhotos(
        TourPlanRequest $request,
        TourPlan $tour,
        StoreTourPhoto $storePhoto,
        CheckPlanLimit $checkLimit,
    ): void {
        $removed = array_map('intval', (array) $request->input('remove_photos', []));

        foreach ($tour->photos()->whereIn('id', $removed)->get() as $photo) {
            $storePhoto->delete($photo->path);

            $photo->delete();
        }

        $files = $request->file('photos', []);

        if (! is_array($files)) {
            return;
        }

        $last = $tour->photos()->max('position');
        $position = $last === null ? 0 : (int) $last + 1;

        foreach (array_values($files) as $index => $file) {
            // The plan's limit on photos per trip, checked on the
            // server. The count is the trip's own photos, not the
            // person's, because the limit is per trip.
            if (! $checkLimit->allows($tour->user, 'photos_per_trip', $tour->photos()->count())) {
                break;
            }

            $path = $storePhoto($file);

            $tour->photos()->create([
                'path' => $path,
                'position' => $position + $index,
            ]);
        }
    }

    public function destroy(TourPlan $tour, StoreTourCover $storeCover): RedirectResponse
    {
        $this->authorize('delete', $tour);

        $storeCover->delete($tour->cover_image);

        $tour->delete();

        return Redirect::route('dashboard');
    }
}
