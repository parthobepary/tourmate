<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\Notify;
use App\Actions\RecordNotification;
use App\Actions\StorePostPhoto;
use App\Events\PostCommented;
use App\Events\PostLiked;
use App\Events\UserMentioned;
use App\Http\Requests\TravelPostRequest;
use App\Models\PostComment;
use App\Models\PostLike;
use App\Models\TourPlan;
use App\Models\TravelPost;
use App\Models\User;
use App\Support\Mentions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TravelPostController extends Controller
{
    /**
     * The feed: the posts the reader may see, newest first.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $posts = TravelPost::query()
            ->forFeed($user)
            ->with('photos')
            ->paginate(12)
            ->withQueryString();

        $postIds = $posts->pluck('id')->all();

        // The same shape the post page sends, so the card shows the
        // linked trip and a plain date here too.
        $posts->through(fn (TravelPost $post): array => $post->toCardArray());

        return Inertia::render('TravelPosts/Index', [
            'posts' => $posts,
            // Which of the posts the reader has already liked, so the
            // button starts in the right state.
            'liked_post_ids' => $this->likedPostIds($postIds, $user),
            ...PostLike::summaryFor($postIds, $user),
            'filters' => [
                'scope' => $request->query('scope', 'all'),
            ],
            'upcoming_trips' => $this->upcomingTrips($user),
            'my_next_trips' => $this->myNextTrips($user),
            'suggested_travellers' => $this->suggestedTravellers($user),
        ]);
    }

    /**
     * The next open trips, for the row at the top of the feed.
     *
     * @return list<array<string, mixed>>
     */
    private function upcomingTrips(?User $user): array
    {
        return TourPlan::query()
            ->visibleTo($user)
            ->open()
            ->with('user:id,name,avatar')
            ->orderBy('start_date')
            ->limit(8)
            ->get(['id', 'user_id', 'title', 'slug', 'destination', 'start_date', 'cover_image'])
            ->map(fn (TourPlan $trip): array => [
                'id' => $trip->id,
                'title' => $trip->title,
                'slug' => $trip->slug,
                'destination' => $trip->destination,
                'start_date' => $trip->start_date?->toDateString(),
                'cover_url' => $trip->cover_url,
                'planner' => $trip->user?->toSummaryArray(),
            ])
            ->all();
    }

    /**
     * The reader's own next trips, planned or joined, for beside the feed.
     *
     * @return list<array<string, mixed>>
     */
    private function myNextTrips(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return TourPlan::query()
            ->where(fn ($query) => $query
                ->where('user_id', $user->id)
                ->orWhereHas('members', fn ($members) => $members->whereKey($user->id)))
            ->whereDate('start_date', '>=', today())
            ->orderBy('start_date')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'destination', 'start_date'])
            ->map(fn (TourPlan $trip): array => [
                'id' => $trip->id,
                'title' => $trip->title,
                'slug' => $trip->slug,
                'destination' => $trip->destination,
                'start_date' => $trip->start_date?->toDateString(),
            ])
            ->all();
    }

    /**
     * A few travellers the reader does not follow yet.
     *
     * The same rules as the directory: nobody who turned discovery off,
     * and nobody on either side of a block.
     *
     * @return list<array<string, mixed>>
     */
    private function suggestedTravellers(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return User::query()
            ->discoverable()
            ->visibleTo($user)
            ->whereNotIn('id', $user->followingIdsQuery())
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'name', 'avatar', 'city'])
            ->map(fn (User $traveller): array => [
                ...$traveller->toSummaryArray(),
                'city' => $traveller->city,
            ])
            ->all();
    }

    /**
     * The posts in a list the reader has liked.
     *
     * @param  list<int>  $postIds
     * @return list<int>
     */
    private function likedPostIds(array $postIds, ?User $user): array
    {
        if ($user === null || $postIds === []) {
            return [];
        }

        return PostLike::query()
            ->where('user_id', $user->id)
            ->whereIn('travel_post_id', $postIds)
            ->pluck('travel_post_id')
            ->all();
    }

    /**
     * The form for writing a post.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('TravelPosts/Create', [
            'visibilities' => TravelPost::VISIBILITIES,
            'trips' => $this->linkableTrips($request),
        ]);
    }

    /**
     * Write a post.
     */
    public function store(
        TravelPostRequest $request,
        StorePostPhoto $storePhoto,
    ): RedirectResponse {
        // A post with neither text nor a photo is an empty card in the
        // feed, so it is refused rather than published.
        if (! $request->hasContent()) {
            return Redirect::route('posts.create')
                ->with('error', 'Write something or add a photo before posting.');
        }

        $post = $request->user()->travelPosts()->create([
            ...$request->postData(),
            'tour_plan_id' => $this->readableTripId($request),
        ]);

        $this->storePhotos($request, $post, $storePhoto);

        $this->mentionPeople($request, $post);

        return Redirect::route('posts.show', $post->id);
    }

    /**
     * A single post.
     */
    public function show(Request $request, TravelPost $post): Response
    {
        // A post that should not be seen is not found — a 403 would tell
        // the reader that the post is there.
        if (! $post->isVisibleTo($request->user())) {
            abort(404);
        }

        $post->load([
            'author:id,name,avatar,city',
            'tourPlan:id,title,slug,destination',
            'photos',
        ]);

        $comments = $post->comments()
            ->whereNull('parent_id')
            ->with(['author:id,name,avatar', 'replies.author:id,name,avatar'])
            ->get();

        $user = $request->user();

        return Inertia::render('TravelPosts/Show', [
            'post' => $post->toCardArray(),
            'comments' => $comments->map(fn (PostComment $comment): array => $comment->toListArray())->all(),
            'can_edit' => $user ? $user->can('update', $post) : false,
            'can_comment' => $user ? $user->can('comment', $post) : false,
            'is_liked' => $user !== null && $post->likes()->where('user_id', $user->id)->exists(),
            // The same list the feed sends, so the card can read the
            // like state the same way on both pages.
            'liked_post_ids' => $this->likedPostIds([$post->id], $user),
            ...PostLike::summaryFor([$post->id], $user),
        ]);
    }

    /**
     * The form for changing a post.
     */
    public function edit(Request $request, TravelPost $post): Response
    {
        $this->authorize('update', $post);

        $post->load('photos');

        return Inertia::render('TravelPosts/Edit', [
            'post' => $post->toCardArray(),
            'visibilities' => TravelPost::VISIBILITIES,
            'trips' => $this->linkableTrips($request),
        ]);
    }

    /**
     * Change a post.
     */
    public function update(
        TravelPostRequest $request,
        TravelPost $post,
        StorePostPhoto $storePhoto,
    ): RedirectResponse {
        $this->authorize('update', $post);

        $post->fill([
            ...$request->postData(),
            'tour_plan_id' => $this->readableTripId($request),
        ]);

        $post->save();

        $this->syncPhotos($request, $post, $storePhoto);

        return Redirect::route('posts.show', $post->id);
    }

    /**
     * Remove a post.
     */
    public function destroy(Request $request, TravelPost $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        // A soft delete updates the row rather than removing it, so the
        // photos have to be cleared by hand — the foreign key never
        // fires. The comments go with it for good, so a removed post
        // leaves nothing behind.
        foreach ($post->photos as $photo) {
            Storage::disk('public')->delete($photo->path);
        }

        $post->photos()->delete();
        $post->likes()->delete();
        $post->comments()->forceDelete();

        $post->delete();

        return Redirect::route('posts.index');
    }

    /**
     * Like a post.
     */
    public function like(Request $request, TravelPost $post): RedirectResponse
    {
        $this->authorize('like', $post);

        $validated = $request->validate([
            'reaction' => ['nullable', 'string', Rule::in(PostLike::REACTIONS)],
        ]);

        $reaction = $validated['reaction'] ?? PostLike::REACTION_LIKE;

        $like = PostLike::query()->firstOrCreate([
            'travel_post_id' => $post->id,
            'user_id' => $request->user()->id,
        ], ['reaction' => $reaction]);

        // Changing one reaction for another moves no count and tells
        // nobody again.
        if (! $like->wasRecentlyCreated && $like->reaction !== $reaction) {
            $like->update(['reaction' => $reaction]);
        }

        // The count is only moved when the like is new — the row's own
        // creation is what says so.
        if ($like->wasRecentlyCreated) {
            $post->increment('likes_count');

            (new BroadcastToRoom())->handle(new PostLiked($like));

            // And it is written down, so it survives a refresh.
            (new Notify(app(RecordNotification::class)))->postLiked($post, $request->user(), $reaction);
        }

        return back();
    }

    /**
     * Take a like back.
     */
    public function unlike(Request $request, TravelPost $post): RedirectResponse
    {
        $this->authorize('like', $post);

        $deleted = $post->likes()
            ->where('user_id', $request->user()->id)
            ->delete();

        if ($deleted > 0) {
            $post->decrement('likes_count');
        }

        return back();
    }

    /**
     * The trips a post may be linked to.
     *
     * Only the reader's own trips and the trips they are on — a post
     * cannot be linked to a trip the reader has no part in.
     *
     * @return list<array<string, mixed>>
     */
    private function linkableTrips(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [];
        }

        $tripIds = $user->readableTripIds();

        if ($tripIds === []) {
            return [];
        }

        return TourPlan::query()
            ->whereIn('id', $tripIds)
            ->orderByDesc('start_date')
            ->get(['id', 'title', 'slug', 'destination'])
            ->map(fn (TourPlan $trip): array => [
                'id' => $trip->id,
                'title' => $trip->title,
                'slug' => $trip->slug,
                'destination' => $trip->destination,
            ])
            ->all();
    }

    /**
     * The trip a post is linked to, if the reader may link it.
     */
    private function readableTripId(TravelPostRequest $request): ?int
    {
        $tripId = $request->input('tour_plan_id');

        if ($tripId === null) {
            return null;
        }

        $allowed = $request->user()->readableTripIds();

        return in_array((int) $tripId, $allowed, true) ? (int) $tripId : null;
    }

    /**
     * Store the photos that came with the form.
     */
    private function storePhotos(
        TravelPostRequest $request,
        TravelPost $post,
        StorePostPhoto $storePhoto,
    ): void {
        $files = $request->file('photos', []);

        if (! is_array($files)) {
            return;
        }

        foreach (array_values($files) as $index => $file) {
            $post->photos()->create([
                'path' => $storePhoto($file),
                'position' => $index,
            ]);
        }
    }

    /**
     * Change the photos on a post.
     *
     * Only the photos the person took off are removed. The ones already
     * on the post stay, and the new ones go after them.
     */
    private function syncPhotos(
        TravelPostRequest $request,
        TravelPost $post,
        StorePostPhoto $storePhoto,
    ): void {
        $removed = array_map('intval', (array) $request->input('remove_photos', []));

        foreach ($post->photos()->whereIn('id', $removed)->get() as $photo) {
            $storePhoto->delete($photo->path);

            $photo->delete();
        }

        $files = $request->file('photos', []);

        if (! is_array($files)) {
            return;
        }

        $room = max(0, 9 - $post->photos()->count());
        $position = ($post->photos()->max('position') ?? -1) + 1;

        foreach (array_slice(array_values($files), 0, $room) as $index => $file) {
            $post->photos()->create([
                'path' => $storePhoto($file),
                'position' => $position + $index,
            ]);
        }
    }

    /**
     * Tell the people a post mentions that they were mentioned.
     *
     * A mention can only reach somebody who is on the trip the post is
     * linked to, or somebody who is already on the site — the name is
     * looked up among the people who could read the post.
     */
    private function mentionPeople(TravelPostRequest $request, TravelPost $post): void
    {
        $body = (string) $post->body;

        if ($body === '') {
            return;
        }

        $candidates = User::query()
            ->where('id', '!=', $request->user()->id)
            ->whereIn('id', $this->mentionableIds($post))
            ->get();

        foreach (Mentions::usersIn($body, $candidates) as $mentioned) {
            (new BroadcastToRoom())->handle(new UserMentioned(
                mentioned: $mentioned,
                actor: $request->user(),
                context: 'in a post',
                url: route('posts.show', $post->id),
            ));

            // And it is written down, so it survives a refresh.
            (new Notify(app(RecordNotification::class)))->userMentioned(
                $mentioned,
                $request->user(),
                route('posts.show', $post->id),
            );
        }
    }

    /**
     * The people who could be mentioned in a post.
     *
     * @return list<int>
     */
    private function mentionableIds(TravelPost $post): array
    {
        $ids = [];

        if ($post->tour_plan_id !== null) {
            $trip = $post->tourPlan;

            if ($trip !== null) {
                $ids[] = $trip->user_id;

                $ids = [...$ids, ...$trip->planners()->pluck('users.id')->all()];
                $ids = [...$ids, ...$trip->members()->pluck('users.id')->all()];
            }
        }

        return array_values(array_unique($ids));
    }
}
