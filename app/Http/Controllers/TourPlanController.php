<?php

namespace App\Http\Controllers;

use App\Actions\StartConversation;
use App\Actions\StoreTourCover;
use App\Actions\StoreTourPhoto;
use App\Actions\SyncTourContent;
use App\Http\Requests\TourPlanRequest;
use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\User;
use App\Support\TourFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class TourPlanController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = TourFilters::fromRequest($request);

        $trips = TourPlan::query()
            ->tap(fn (Builder $query) => $filters->apply($query))
            ->forListing()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('TourPlans/Index', [
            'trips' => $trips,
            'filters' => $filters->toArray(),
            'destinations' => TourFilters::destinations(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('TourPlans/Create', [
            'statuses' => TourPlan::STATUSES,
        ]);
    }

    public function store(
        TourPlanRequest $request,
        StoreTourCover $storeCover,
        StoreTourPhoto $storePhoto,
        SyncTourContent $syncContent,
        StartConversation $startConversation,
    ): RedirectResponse {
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
        $this->storePhotos($request, $tourPlan, $storePhoto);

        // The trip gets its group chat straight away, so the planner can
        // start talking to the travellers as they are accepted.
        $startConversation->forTrip($tourPlan);

        return Redirect::route('tours.show', $tourPlan->slug);
    }

    public function show(Request $request, TourPlan $tour): Response
    {
        $tour->load([
            'user:id,name,avatar,city,bio',
            'photos',
            'checklistItems.doneBy:id,name,avatar',
            'itineraryDays',
            'places',
            'tasks.assignee:id,name,avatar',
            'planners:id,name,avatar',
        ]);

        $user = $request->user();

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
            ->get(['id', 'name', 'avatar', 'city']);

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
            'photos' => $tour->photos->map(fn ($photo): array => $photo->toListArray())->all(),
            'checklist' => $tour->checklistItems->map(fn ($item): array => $item->toListArray())->all(),
            'itinerary' => $tour->itineraryDays->map(fn ($day): array => $day->toListArray())->all(),
            'places' => $tour->places->map(fn ($place): array => $place->toListArray())->all(),
            'tasks' => $tour->tasks->map(fn ($task): array => $task->toListArray())->all(),
            'planners' => $tour->plannerUsers()->map(fn (User $planner): array => $planner->toSummaryArray())->all(),
            // The board — the checklist and the jobs — belongs to everyone
            // on the trip, not just to the planner.
            'can_participate' => $user ? $user->can('participate', $tour) : false,
        ]);
    }

    public function edit(TourPlan $tour): Response
    {
        $this->authorize('update', $tour);

        $tour->load(['photos', 'checklistItems', 'itineraryDays', 'places', 'tasks', 'planners']);

        return Inertia::render('TourPlans/Edit', [
            'tour' => $tour->toDetailArray(),
            'statuses' => TourPlan::STATUSES,
            'content' => $tour->toComposerArray(),
            'planners' => $tour->plannerUsers()
                ->map(fn (User $user): array => [...$user->toSummaryArray(), 'city' => $user->city])
                ->all(),
        ]);
    }

    public function update(
        TourPlanRequest $request,
        TourPlan $tour,
        StoreTourCover $storeCover,
        StoreTourPhoto $storePhoto,
        SyncTourContent $syncContent,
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

        $this->storePhotos($request, $tour, $storePhoto);

        return Redirect::route('tours.show', $tour->slug);
    }

    /**
     * Store the photos that came with the form.
     *
     * The gallery is replaced rather than merged, so removing a photo on
     * the form removes it from the trip.
     */
    private function storePhotos(TourPlanRequest $request, TourPlan $tour, StoreTourPhoto $storePhoto): void
    {
        $files = $request->file('photos', []);

        if (! is_array($files)) {
            return;
        }

        // The photos that are still there. The form sends the id of every
        // photo it is keeping.
        $keep = [];

        foreach (array_values($files) as $index => $file) {
            $path = $storePhoto($file);

            $photo = $tour->photos()->create([
                'path' => $path,
                'position' => $index,
            ]);

            $keep[] = $photo->id;
        }

        // Anything that was dropped is removed, along with its file.
        foreach ($tour->photos()->get() as $photo) {
            if (! in_array($photo->id, $keep, true)) {
                $storePhoto->delete($photo->path);

                $photo->delete();
            }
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
