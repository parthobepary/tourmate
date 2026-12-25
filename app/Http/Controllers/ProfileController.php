<?php

namespace App\Http\Controllers;

use App\Actions\KeepImage;
use App\Actions\StoreAvatar;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\EmergencyContact;
use App\Models\PostLike;
use App\Models\TravelPost;
use App\Models\User;
use App\Support\TripRecord;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $user->loadMissing('travelInterests');

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'genders' => User::GENDERS,
            // The preferences, so the form is seeded with what is already
            // set rather than starting blank.
            'preferences' => $user->toPreferencesArray(),
            'travelStyles' => User::travelStyleLabels(),
            'paces' => User::paceLabels(),
            // The traveller's own emergency contacts. This is the only
            // copy that exists — the phone numbers never appear on a
            // public profile, in the directory, or in anybody else's
            // copy of the page.
            'contacts' => $user->emergencyContacts()
                ->get()
                ->map(fn (EmergencyContact $contact): array => $contact->toOwnArray())
                ->all(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, StoreAvatar $storeAvatar): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validated();

        // The interests are stored in their own table, so they are taken
        // out of the fill — the column does not exist on the user.
        $interests = $request->interestList();

        $user->fill(Arr::except($validated, ['avatar', 'remove_avatar', 'interests']));

        if ($request->hasFile('avatar')) {
            $user->avatar = $storeAvatar($request->file('avatar'), $user->avatar);
        } elseif ($request->boolean('remove_avatar') && $user->avatar) {
            (new KeepImage)->delete($user->avatar);
            $user->avatar = null;
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        // The interests are replaced rather than merged, so an interest
        // the person removed is actually removed.
        $user->travelInterests()->delete();

        foreach ($interests as $interest) {
            $user->travelInterests()->create(['interest' => $interest]);
        }

        return Redirect::route('profile.edit');
    }

    /**
     * Display another user's public profile.
     */
    public function show(User $user): Response
    {
        $viewer = request()->user();

        // Only the trips the reader is allowed to find. A trip kept out
        // of the browse list is not on the planner's profile either.
        $trips = $user->tourPlans()
            ->visibleTo($viewer)
            ->open()
            ->forListing()
            ->limit(12)
            ->get();

        // The person's travel posts — but only the ones the reader is
        // allowed to read. A private post is not on a public profile,
        // even to its author.
        $posts = TravelPost::query()
            ->forFeed($viewer)
            ->where('user_id', $user->id)
            ->with('photos')
            ->limit(12)
            ->get();

        // A person who has blocked somebody is not shown them at all,
        // and neither is the other way round.
        $blocked = $viewer !== null
            && ($viewer->hasBlocked($user->id) || $user->hasBlocked($viewer->id));

        // How many trips this person has actually seen through. It is the
        // thing somebody reads before agreeing to travel with a stranger,
        // so it goes on every profile, including their own.
        $record = TripRecord::for($user);

        // The trips behind the number, so it can be checked rather than
        // taken on faith. Only the ones the reader is allowed to find.
        $completedTrips = TripRecord::finishedTripsQuery($user)
            ->whereHas('completions', fn ($completions) => $completions->where('user_id', $user->id))
            ->visibleTo($viewer)
            ->forListing()
            ->reorder('completed_at', 'desc')
            ->limit(12)
            ->get();

        $user->loadMissing('travelInterests');

        return Inertia::render('Profile/Show', [
            'profile' => [
                ...$user->toSummaryArray(),
                'bio' => $user->bio,
                'city' => $user->city,
                'joined_at' => $user->created_at?->toDateString(),
                'is_own_profile' => $user->is($viewer),
                'followers_count' => $user->followers()->count(),
                'following_count' => $user->following()->count(),
                'is_following' => $viewer !== null && $viewer->isFollowing($user->id),
                'is_blocked' => $blocked,
                // What this person's trip record says about them.
                'record' => $record->toArray(),
                // The preferences, so somebody can tell whether they would
                // suit each other. The contact details are not here —
                // the email and the phone number are never on a public
                // profile.
                ...$user->toPreferencesArray(),
            ],
            'trips' => $trips,
            // The trips behind the number, so it can be checked rather
            // than taken on faith.
            'completed_trips' => $completedTrips,
            'posts' => $posts->map(fn (TravelPost $post): array => $post->toCardArray())->all(),
            // So the like button starts in the right state here too.
            'liked_post_ids' => $viewer === null ? [] : PostLike::query()
                ->where('user_id', $viewer->id)
                ->whereIn('travel_post_id', $posts->pluck('id'))
                ->pluck('travel_post_id')
                ->all(),
            ...PostLike::summaryFor($posts->pluck('id')->all(), $viewer),
        ]);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        if ($user->avatar) {
            (new KeepImage)->delete($user->avatar);
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
