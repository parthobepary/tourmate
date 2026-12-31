<?php

namespace App\Http\Controllers;

use App\Actions\KeepImage;
use App\Actions\StoreScaledPhoto;
use App\Http\Requests\DestinationRequest;
use App\Models\AccommodationListing;
use App\Models\Ad;
use App\Models\Destination;
use App\Models\DestinationReview;
use App\Models\GuideProfile;
use App\Support\Districts;
use App\Support\UniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Guides to places, written by the people who went.
 *
 * Nothing written here reaches a reader before a moderator approves it.
 */
class DestinationController extends Controller
{
    public const SORTS = ['newest', 'popular', 'rating'];

    /**
     * Every approved destination.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->value());
        $district = $request->string('district')->value();
        $category = $request->string('category')->value();
        $sort = $request->string('sort')->value();
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'newest';

        $destinations = Destination::query()
            ->approved()
            ->forCards()
            ->when($search !== '', function (Builder $query) use ($search): void {
                // A district typed in Bangla finds the district too.
                $districts = array_keys(array_filter(
                    Districts::NAMES,
                    fn (string $bangla): bool => str_contains($bangla, $search),
                ));

                $query->where(fn (Builder $inner) => $inner
                    ->whereLike('name', '%'.$search.'%')
                    ->orWhereLike('district', '%'.$search.'%')
                    ->orWhereLike('upazila', '%'.$search.'%')
                    ->orWhereIn('district', $districts));
            })
            ->when(isset(Districts::NAMES[$district]), fn (Builder $query) => $query->where('district', $district))
            ->when(isset(Destination::CATEGORIES[$category]), fn (Builder $query) => $query->where('category', $category))
            ->when($sort === 'popular', fn (Builder $query) => $query->orderByDesc('views'))
            ->when($sort === 'rating', fn (Builder $query) => $query->orderByDesc('reviews_avg_rating'))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Destination $destination): array => $destination->toCardArray());

        return Inertia::render('Destinations/Index', [
            'destinations' => $destinations,
            'filters' => ['q' => $search, 'district' => $district, 'category' => $category, 'sort' => $sort],
            'categories' => Destination::CATEGORIES,
            'districts' => Districts::options(),
            'ad' => Ad::pick(),
        ]);
    }

    /**
     * One destination.
     */
    public function show(Request $request, Destination $destination): Response
    {
        $user = $request->user();

        // One that is not approved is not found, rather than forbidden,
        // so a stranger does not learn that it is there.
        abort_unless($destination->isApproved() || $user?->can('view', $destination), 404);

        $this->countView($request, $destination);

        $destination->load('photos')->loadCount(['reviews', 'interestedUsers'])->loadAvg('reviews', 'rating');

        $reviews = $destination->reviews()->with('user')->latest()->limit(30)->get();

        return Inertia::render('Destinations/Show', [
            'destination' => $destination->toDetailArray(),
            'reviews' => $reviews->map(fn (DestinationReview $review): array => $review->toListArray())->all(),
            'my_review' => $user === null ? null : $destination->reviews()
                ->where('user_id', $user->id)
                ->first(['rating', 'body']),
            'interested_count' => $destination->interested_users_count,
            'is_interested' => $user !== null && $destination->interestedUsers()->whereKey($user->id)->exists(),
            'can_edit' => $user !== null && $user->can('update', $destination),
            'can_review' => $user !== null && $user->can('review', $destination),
            'nearby' => Destination::query()
                ->approved()
                ->forCards()
                ->where('district', $destination->district)
                ->whereKeyNot($destination->id)
                ->orderByDesc('views')
                ->limit(3)
                ->get()
                ->map(fn (Destination $near): array => $near->toCardArray())
                ->all(),
            'guides' => GuideProfile::query()
                ->where('is_approved', true)
                ->where('is_active', true)
                ->whereJsonContains('destinations', $destination->district)
                ->limit(3)
                ->get(['id', 'name', 'slug'])
                ->map(fn (GuideProfile $guide): array => $guide->only(['id', 'name', 'slug']))
                ->all(),
            'stays' => AccommodationListing::query()
                ->where('is_approved', true)
                ->where('is_active', true)
                ->where(fn (Builder $query) => $query
                    ->whereLike('destination', '%'.$destination->district.'%')
                    ->orWhereLike('locality', '%'.$destination->district.'%'))
                ->limit(3)
                ->get(['id', 'name', 'slug', 'type'])
                ->map(fn (AccommodationListing $stay): array => [
                    ...$stay->only(['id', 'name', 'slug']),
                    'type_label' => AccommodationListing::typeLabels()[$stay->type] ?? $stay->type,
                ])
                ->all(),
            'ad' => Ad::pick(),
        ]);
    }

    /**
     * What the signed-in person has written.
     */
    public function mine(Request $request): Response
    {
        return Inertia::render('Destinations/Mine', [
            'destinations' => Destination::query()
                ->where('user_id', $request->user()->id)
                ->forCards()
                ->latest()
                ->get()
                ->map(fn (Destination $destination): array => $destination->toOwnerArray())
                ->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Destinations/Form', $this->formOptions());
    }

    public function store(DestinationRequest $request, StoreScaledPhoto $storePhoto): RedirectResponse
    {
        $user = $request->user();

        // A person never sees this field; a script fills it in. The
        // script is told it worked.
        if ($request->filled('website')) {
            return redirect()->route('destinations.index');
        }

        $destination = Destination::query()->create([
            ...$request->destinationData(),
            'user_id' => $user?->id,
            'contributor_name' => $user?->name ?? $request->input('contributor_name'),
            'contributor_email' => $user?->email ?? $request->input('contributor_email'),
            'slug' => UniqueSlug::for(Destination::class, $request->input('name'), 'place'),
            'status' => Destination::STATUS_PENDING,
        ]);

        $this->addPhotos($request, $destination, $storePhoto);

        return redirect()
            ->route($user === null ? 'destinations.index' : 'destinations.mine')
            ->with('success', 'Thank you. A moderator will check it before it goes up.');
    }

    public function edit(Destination $destination): Response
    {
        $this->authorize('update', $destination);

        return Inertia::render('Destinations/Form', [
            ...$this->formOptions(),
            'destination' => $destination->load('photos')->toOwnerArray(),
        ]);
    }

    /**
     * Change a destination.
     *
     * An author's change is checked again, or an approved page could be
     * turned into anything. A moderator's change is not.
     */
    public function update(DestinationRequest $request, Destination $destination, StoreScaledPhoto $storePhoto): RedirectResponse
    {
        $this->authorize('update', $destination);

        $moderator = $request->user()->isModerator();

        $destination->update([
            ...$request->destinationData(),
            ...($moderator ? [] : ['status' => Destination::STATUS_PENDING, 'review_note' => null]),
        ]);

        $destination->photos()
            ->whereKey($request->input('remove_photos', []))
            ->get()
            ->each(function ($photo): void {
                (new KeepImage)->delete($photo->path);
                $photo->delete();
            });

        $this->addPhotos($request, $destination, $storePhoto);

        return redirect()
            ->route('destinations.show', $destination->slug)
            ->with('success', $moderator ? 'Saved.' : 'Saved. A moderator will check it again before it goes up.');
    }

    public function destroy(Destination $destination): RedirectResponse
    {
        $this->authorize('delete', $destination);

        $paths = [
            ...$destination->photos()->pluck('path'),
            ...$destination->suggestions()->pluck('photos')->flatten()->filter(),
        ];

        $destination->delete();

        foreach (array_unique($paths) as $path) {
            (new KeepImage)->delete($path);
        }

        return redirect()->route('destinations.mine')->with('success', 'Removed.');
    }

    /**
     * Say "I want to go", or take it back.
     */
    public function toggleInterest(Request $request, Destination $destination): RedirectResponse
    {
        abort_unless($destination->isApproved(), 404);

        $destination->interestedUsers()->toggle($request->user()->id);

        return back();
    }

    /**
     * Rate a destination. Doing it again changes the first one.
     */
    public function storeReview(Request $request, Destination $destination): RedirectResponse
    {
        $this->authorize('review', $destination);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $destination->reviews()->updateOrCreate(['user_id' => $request->user()->id], $validated);

        return back()->with('success', 'Your review is up.');
    }

    /**
     * Offer something to add to a destination.
     */
    public function storeSuggestion(Request $request, Destination $destination, StoreScaledPhoto $storePhoto): RedirectResponse
    {
        abort_unless($destination->isApproved(), 404);

        $user = $request->user();

        $validated = $request->validate([
            'contributor_name' => [Rule::requiredIf($user === null), 'nullable', 'string', 'max:120'],
            'contributor_email' => [Rule::requiredIf($user === null), 'nullable', 'email', 'max:200'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ]);

        if (! $request->filled('website')) {
            $destination->suggestions()->create([
                'user_id' => $user?->id,
                'contributor_name' => $user?->name ?? $validated['contributor_name'],
                'contributor_email' => $user?->email ?? $validated['contributor_email'],
                'body' => $validated['body'],
                'photos' => array_map(
                    fn ($file): string => $storePhoto($file, 'destinations'),
                    $request->file('photos', []),
                ),
            ]);
        }

        return back()->with('success', 'Thank you. A moderator will check it before it is added.');
    }

    /**
     * Count a visit once per visitor, and not the author's own.
     */
    private function countView(Request $request, Destination $destination): void
    {
        $key = 'destination_seen.'.$destination->id;

        if (! $destination->isApproved()
            || $request->session()->has($key)
            || ($destination->user_id !== null && $destination->user_id === $request->user()?->id)) {
            return;
        }

        $request->session()->put($key, true);

        Destination::withoutTimestamps(fn () => $destination->increment('views'));
    }

    private function addPhotos(Request $request, Destination $destination, StoreScaledPhoto $storePhoto): void
    {
        $position = (int) $destination->photos()->max('position');

        foreach ($request->file('photos', []) as $file) {
            $destination->photos()->create([
                'path' => $storePhoto($file, 'destinations'),
                'position' => ++$position,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => Destination::CATEGORIES,
            'districts' => Districts::options(),
        ];
    }
}
