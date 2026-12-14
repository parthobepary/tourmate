<?php

namespace App\Actions;

use App\Models\Place;
use App\Support\PlaceProvider;
use Illuminate\Support\Facades\DB;

/**
 * Takes a place the provider found and keeps it in our own table.
 *
 * The rule that matters here: a place the provider gave us a position
 * for is a **verified** place. A place somebody typed is not, and the
 * two are kept apart by the `kind` column so the interface can say
 * which one it is looking at.
 */
class SaveProviderPlace
{
    public function __construct(
        private readonly PlaceProvider $provider,
    ) {}

    /**
     * Save one provider result as a place.
     *
     * The same place is never saved twice — the provider's own id is
     * what it is matched on, so a repeated search updates the row
     * rather than making another one.
     *
     * @param  array<string, mixed>  $result
     */
    public function handle(array $result): ?Place
    {
        $name = trim((string) ($result['name'] ?? ''));

        if ($name === '') {
            return null;
        }

        $latitude = $result['latitude'] ?? null;
        $longitude = $result['longitude'] ?? null;

        $hasPosition = is_numeric($latitude) && is_numeric($longitude);

        $attributes = [
            'name' => $name,
            'latitude' => $hasPosition ? (float) $latitude : null,
            'longitude' => $hasPosition ? (float) $longitude : null,
            'address' => $result['address'] ?? null,
            'locality' => $result['locality'] ?? null,
            'category' => $result['category'] ?? null,
            'kind' => Place::KIND_PROVIDER,
            'provider' => $result['provider'] ?? PlaceProvider::PROVIDER_NAME,
            'source_url' => $result['source_url'] ?? null,
            // A place only counts as verified when it came from a
            // provider *and* the provider gave it a position.
            'verified_at' => $hasPosition ? now() : null,
        ];

        $providerPlaceId = $this->providerId($result);

        return DB::transaction(function () use ($attributes, $name, $providerPlaceId): ?Place {
            $place = null;

            if ($providerPlaceId !== null) {
                $place = Place::query()
                    ->where('provider', $attributes['provider'])
                    ->where('provider_place_id', $providerPlaceId)
                    ->first();
            }

            if ($place === null) {
                // The same place may already have been saved by name —
                // a traveller searched for it, then picked it again.
                $place = Place::query()
                    ->where('name', $name)
                    ->where('locality', $attributes['locality'])
                    ->first();
            }

            if ($place === null) {
                return Place::query()->create($attributes);
            }

            // A place somebody typed is upgraded to a provider place
            // once the provider confirms where it is.
            $place->fill($attributes);

            if ($place->isDirty() || $place->kind !== Place::KIND_PROVIDER) {
                $place->save();
            }

            return $place;
        });
    }

    /**
     * The provider's own id for the place, when it gave one.
     */
    private function providerId(array $result): ?string
    {
        $id = $result['provider_place_id'] ?? null;

        if (! is_string($id) && ! is_int($id)) {
            return null;
        }

        $id = trim((string) $id);

        return $id === '' ? null : $id;
    }
}
