<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\Notify;
use App\Actions\RecordNotification;
use App\Events\UserFollowed;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class SocialController extends Controller
{
    /**
     * Follow a person.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $this->authorize('follow', $user);

        // A person who has blocked somebody cannot be followed by them,
        // and a person cannot follow somebody who has blocked them.
        if ($user->hasBlocked($request->user()->id) || $request->user()->hasBlocked($user->id)) {
            return back()->with('error', 'That person cannot be followed.');
        }

        $follow = UserFollow::query()->firstOrCreate([
            'follower_id' => $request->user()->id,
            'followed_id' => $user->id,
        ]);

        if ($follow->wasRecentlyCreated) {
            (new BroadcastToRoom())->handle(new UserFollowed($follow));

            // And it is written down, so it survives a refresh.
            (new Notify(app(RecordNotification::class)))->userFollowed($follow);
        }

        return back();
    }

    /**
     * Stop following a person.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('follow', $user);

        UserFollow::query()
            ->where('follower_id', $request->user()->id)
            ->where('followed_id', $user->id)
            ->delete();

        return back();
    }

    /**
     * Block a person.
     *
     * A block also takes the follow with it, in both directions —
     * otherwise the blocked person would keep seeing the blocker in
     * their feed.
     */
    public function block(Request $request, User $user): RedirectResponse
    {
        $this->authorize('block', $user);

        // The blocker is the person asking; the route's user is the one
        // being blocked.
        $request->user()->blockedUsers()->syncWithoutDetaching([$user->id]);

        UserFollow::query()
            ->where(function ($query) use ($user, $request): void {
                $query->where('follower_id', $request->user()->id)
                    ->where('followed_id', $user->id);

                $query->orWhere(function ($inner) use ($user, $request): void {
                    $inner->where('follower_id', $user->id)
                        ->where('followed_id', $request->user()->id);
                });
            })
            ->delete();

        return back()->with('status', 'That person is blocked.');
    }

    /**
     * Unblock a person.
     */
    public function unblock(Request $request, User $user): RedirectResponse
    {
        $this->authorize('block', $user);

        $request->user()->blockedUsers()->detach($user->id);

        return back()->with('status', 'That person is unblocked.');
    }
}
