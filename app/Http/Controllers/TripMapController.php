<?php

namespace App\Http\Controllers;

use App\Actions\EnrichTripPlaces;
use App\Models\TourPlan;
use App\Support\NearbyServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The trip on a map.
 *
 * The map is drawn from the trip's own places. A place with no
 * coordinates is not given one — it is simply not on the map, and the
 * page says how many were left off.
 *
 * There is no map library and no API key in the browser. The base
 * layer is a tile server, and the pins are positioned by the server,
 * so the bundle carries no secret and the page needs no third-party
 * JavaScript to work.
 */
class TripMapController extends Controller
{
    /**
     * The trip's map.
     */
    public function show(Request $request, TourPlan $tour): Response
    {
        // A trip the reader may not find is a 404, not a 403. A 403
        // would tell them the trip exists, and the point of keeping it
        // out of the list is that they cannot reach it at all.
        abort_unless($tour->isVisibleTo($request->user()), 404);

        $places = $tour->mappedPlaces()->get();
        $stops = $tour->mappedStops()->get();

        $markers = $this->markers($tour, $places, $stops);

        $unplaced = $tour->places()
            ->where(function ($query): void {
                $query->whereNull('latitude')->orWhereNull('longitude');
            })
            ->count();

        return Inertia::render('TourPlans/Map', [
            'tour' => $tour->toDetailArray(),
            'markers' => $markers,
            'bounds' => $this->bounds($markers),
            'center' => $this->center($markers),
            'unplaced_count' => $unplaced,
            'total_count' => $tour->places()->count(),
            'nearby' => $this->nearby($tour, $markers),
        ]);
    }

    /**
     * Ask the provider where the trip's places are.
     */
    public function enrich(Request $request, TourPlan $tour, EnrichTripPlaces $enrich): RedirectResponse
    {
        $this->authorize('update', $tour);

        $result = $enrich->handle($tour);

        if ($result['updated'] === 0 && $result['unresolved'] !== []) {
            return back()->with('error', 'We could not work out where those places are.');
        }

        if ($result['updated'] === 0) {
            return back()->with('success', 'Every place on this trip already has a position.');
        }

        return back()->with('success', 'Found '.$result['updated'].' place'.($result['updated'] === 1 ? '' : 's').'.');
    }

    /**
     * The pins, ready for the map.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\TourPlace>  $places
     * @param  \Illuminate\Support\Collection<int, \App\Models\ItineraryStop>  $stops
     * @return list<array<string, mixed>>
     */
    private function markers(TourPlan $tour, $places, $stops): array
    {
        $markers = [];

        foreach ($places as $place) {
            $markers[] = [
                'id' => 'place-'.$place->id,
                'kind' => 'place',
                'title' => $place->name,
                'note' => $place->note,
                'latitude' => (float) $place->latitude,
                'longitude' => (float) $place->longitude,
                'is_verified' => $place->isVerified(),
                'position' => $place->position,
                'url' => route('tours.show', $tour->slug),
            ];
        }

        foreach ($stops as $stop) {
            $markers[] = [
                'id' => 'stop-'.$stop->id,
                'kind' => 'stop',
                'title' => $stop->title,
                'note' => $stop->note,
                'latitude' => (float) $stop->latitude,
                'longitude' => (float) $stop->longitude,
                'is_verified' => $stop->isVerified(),
                'position' => $stop->position,
                'url' => route('tours.itinerary.index', $tour->slug),
            ];
        }

        return $markers;
    }

    /**
     * The area the map should show.
     *
     * @param  list<array<string, mixed>>  $markers
     * @return array<string, float>|null
     */
    private function bounds(array $markers): ?array
    {
        if ($markers === []) {
            return null;
        }

        $latitudes = array_column($markers, 'latitude');
        $longitudes = array_column($markers, 'longitude');

        return [
            'south' => min($latitudes),
            'west' => min($longitudes),
            'north' => max($latitudes),
            'east' => max($longitudes),
        ];
    }

    /**
     * The middle of the map.
     *
     * @param  list<array<string, mixed>>  $markers
     * @return array{lat: float, lng: float}|null
     */
    private function center(array $markers): ?array
    {
        if ($markers === []) {
            return null;
        }

        $latitudes = array_column($markers, 'latitude');
        $longitudes = array_column($markers, 'longitude');

        return [
            'lat' => (min($latitudes) + max($latitudes)) / 2,
            'lng' => (min($longitudes) + max($longitudes)) / 2,
        ];
    }

    /**
     * The emergency services near the trip, when they can be sourced.
     *
     * The spec for this phase is careful: nearby services are shown
     * **only when reliable, sourced data is available**. A hospital
     * nobody can point at is worse than no hospital, because somebody
     * in trouble will believe it.
     *
     * @param  list<array<string, mixed>>  $markers
     * @return list<array<string, mixed>>
     */
    private function nearby(TourPlan $tour, array $markers): array
    {
        if ($markers === []) {
            return [];
        }

        $provider = app()->make(NearbyServiceProvider::class);

        if (! $provider->isConfigured()) {
            return [];
        }

        // The first pin is used as the centre to look around, because
        // the trip's places are the ones the group chose.
        $center = $this->center($markers);

        if ($center === null) {
            return [];
        }

        $destination = trim((string) $tour->destination);

        if ($destination === '') {
            $destination = 'the trip\'s area';
        }

        $services = $provider->nearby($destination, $center['lat'], $center['lng']);

        return array_map(fn (array $service): array => array_merge($service, [
            'kind_label' => NearbyServiceProvider::kindLabels()[$service['kind']] ?? $service['kind'],
        ]), $services);
    }
}
