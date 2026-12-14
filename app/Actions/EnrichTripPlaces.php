<?php

namespace App\Actions;

use App\Models\TourPlan;
use App\Models\TourPlace;
use App\Support\PlaceProvider;

/**
 * Puts real positions on the trip's places.
 *
 * The group may have typed "Shah Rukh's tomb" or "Dhaka University" with
 * no idea where those are. This asks the provider where they are and
 * writes the answer onto the trip's own place rows.
 *
 * **A place the provider cannot find keeps no position.** It is not
 * given a made-up one, and it is not dropped from the trip — it is
 * simply a place without a pin.
 */
class EnrichTripPlaces
{
    public function __construct(
        private readonly PlaceProvider $provider,
    ) {}

    /**
     * The trip's places, with as many positions filled in as the
     * provider could give.
     *
     * @return array{updated: int, unresolved: list<string>}
     */
    public function handle(TourPlan $tour): array
    {
        $places = $tour->places()
            ->where(function ($query): void {
                $query->whereNull('latitude')->orWhereNull('longitude');
            })
            ->get();

        if ($places->isEmpty()) {
            return ['updated' => 0, 'unresolved' => []];
        }

        $results = $this->provider->lookupMany(
            $places->pluck('name')->all(),
        );

        if ($results === []) {
            return [
                'updated' => 0,
                'unresolved' => $places->pluck('name')->all(),
            ];
        }

        $byName = [];

        foreach ($results as $result) {
            $name = trim((string) ($result['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $byName[mb_strtolower($name)] = $result;
        }

        $updated = 0;
        $unresolved = [];

        foreach ($places as $place) {
            $result = $byName[mb_strtolower($place->name)] ?? null;

            if ($result === null) {
                $unresolved[] = $place->name;

                continue;
            }

            if ($this->apply($place, $result)) {
                $updated++;
            }
        }

        return ['updated' => $updated, 'unresolved' => $unresolved];
    }

    /**
     * Write the provider's answer onto one of the trip's places.
     *
     * @param  array<string, mixed>  $result
     */
    private function apply(TourPlace $place, array $result): bool
    {
        $latitude = $result['latitude'] ?? null;
        $longitude = $result['longitude'] ?? null;

        // A place with only half a position is not a place with a
        // position. It keeps none of it.
        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return false;
        }

        $place->latitude = (float) $latitude;
        $place->longitude = (float) $longitude;
        $place->verified_at = now();

        // The canonical place, when the provider gave us one.
        $canonical = \App\Models\Place::query()
            ->where('name', $place->name)
            ->where('kind', \App\Models\Place::KIND_PROVIDER)
            ->first();

        if ($canonical !== null) {
            $place->place_id = $canonical->id;
        }

        $place->save();

        return true;
    }
}
