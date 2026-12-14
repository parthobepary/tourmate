<?php

namespace App\Http\Controllers;

use App\Actions\FindPlaces;
use App\Models\Place;
use App\Models\SavedPlace;
use App\Models\TourPlan;
use App\Models\TourPlace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Finding places, and keeping them.
 *
 * A place can be kept in two places: on a trip's own list, or on the
 * traveller's private wishlist. The wishlist is theirs alone — it is
 * never on a trip page and nobody else sees it.
 */
class PlaceController extends Controller
{
    /**
     * The search page.
     */
    public function index(Request $request, FindPlaces $find): Response
    {
        $query = trim((string) $request->query('q', ''));
        $locality = trim((string) $request->query('locality', ''));

        $places = $query === '' ? collect() : $find->handle($query, $locality);

        return Inertia::render('Places/Index', [
            'query' => $query,
            'locality' => $locality,
            'places' => $places->map(fn (Place $place): array => $place->toSearchArray())->values()->all(),
            'hasProvider' => app()->make(\App\Support\PlaceProvider::class)->isConfigured(),
        ]);
    }

    /**
     * One place, in detail.
     */
    public function show(Request $request, string $name, FindPlaces $find): Response
    {
        $locality = trim((string) $request->query('locality', ''));

        $place = $find->details($name, $locality);

        if ($place === null) {
            return back()->withErrors(['q' => 'We could not find that place.']);
        }

        return Inertia::render('Places/Show', [
            'place' => $place->toSearchArray(),
            'saved' => $request->user()?->savedPlaces()
                ->where('place_id', $place->id)
                ->exists() ?? false,
        ]);
    }

    /**
     * Put a place on a trip's list.
     */
    public function storeOnTrip(Request $request, TourPlan $tour, FindPlaces $find): RedirectResponse
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'locality' => ['nullable', 'string', 'max:200'],
            'place_id' => ['nullable', 'integer', Rule::exists('places', 'id')],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $place = $this->resolvePlace($validated, $find);

        if ($place === null) {
            return back()->withErrors(['name' => 'We could not find that place yet.']);
        }

        $already = TourPlace::query()
            ->where('tour_plan_id', $tour->id)
            ->where('name', $place->name)
            ->exists();

        if ($already) {
            return back()->with('success', $place->name.' is already on this trip.');
        }

        $position = (int) TourPlace::query()
            ->where('tour_plan_id', $tour->id)
            ->max('position');

        TourPlace::query()->create([
            'tour_plan_id' => $tour->id,
            'name' => $place->name,
            'note' => $validated['note'] ?? null,
            'position' => $position + 1,
            'place_id' => $place->id,
            'latitude' => $place->latitude,
            'longitude' => $place->longitude,
            'verified_at' => $place->verified_at,
        ]);

        return back()->with('success', $place->name.' is on the list.');
    }

    /**
     * Put a place on the traveller's own wishlist.
     */
    public function storeOnWishlist(Request $request, FindPlaces $find): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'locality' => ['nullable', 'string', 'max:200'],
            'place_id' => ['nullable', 'integer', Rule::exists('places', 'id')],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $place = $this->resolvePlace($validated, $find);

        if ($place === null) {
            return back()->withErrors(['name' => 'We could not find that place yet.']);
        }

        $userId = $request->user()->id;

        DB::transaction(function () use ($place, $validated, $userId): void {
            SavedPlace::query()->updateOrCreate(
                ['user_id' => $userId, 'place_id' => $place->id],
                ['note' => $validated['note'] ?? null],
            );
        });

        return back()->with('success', $place->name.' is on your saved places.');
    }

    /**
     * Take a place off the traveller's own wishlist.
     */
    public function destroyFromWishlist(Request $request, Place $place): RedirectResponse
    {
        SavedPlace::query()
            ->where('user_id', $request->user()->id)
            ->where('place_id', $place->id)
            ->delete();

        return back()->with('success', 'Removed from your saved places.');
    }

    /**
     * The traveller's own wishlist.
     */
    public function wishlist(Request $request): Response
    {
        $places = $request->user()
            ->savedPlaces()
            ->with('place')
            ->get()
            ->map(fn (SavedPlace $saved): array => array_merge(
                $saved->place?->toSearchArray() ?? ['name' => 'A place'],
                ['saved_id' => $saved->id, 'note' => $saved->note],
            ))
            ->values()
            ->all();

        return Inertia::render('Places/Wishlist', [
            'places' => $places,
        ]);
    }

    /**
     * The place the traveller meant.
     *
     * A place we already know is used as it is. A place we do not know
     * is looked up — and if the provider cannot find it, the traveller
     * is told so rather than being given a place that does not exist.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolvePlace(array $validated, FindPlaces $find): ?Place
    {
        if (! empty($validated['place_id'])) {
            $place = Place::query()->find($validated['place_id']);

            if ($place !== null) {
                return $place;
            }
        }

        return $find->details(
            $validated['name'],
            $validated['locality'] ?? '',
        );
    }
}
