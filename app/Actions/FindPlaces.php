<?php

namespace App\Actions;

use App\Models\Place;
use App\Support\PlaceProvider;
use Illuminate\Support\Collection;

/**
 * Finds places, from our own table first and from the provider second.
 *
 * The order matters. A place that is already in our table is ours, and
 * its own record — with its own provenance — is the answer. The
 * provider is only asked about places we have never seen.
 */
class FindPlaces
{
    public function __construct(
        private readonly PlaceProvider $provider,
        private readonly SaveProviderPlace $save,
    ) {}

    /**
     * The places matching a query.
     *
     * @return Collection<int, Place>
     */
    public function handle(string $query, string $locality = ''): Collection
    {
        $query = trim($query);

        if ($query === '') {
            return collect();
        }

        $ours = Place::query()
            ->where('name', 'like', '%'.$query.'%')
            ->when($locality !== '', fn ($builder) => $builder
                ->where(fn ($inner) => $inner
                    ->where('locality', 'like', '%'.$locality.'%')
                    ->orWhereNull('locality')))
            ->orderByDesc('verified_at')
            ->orderBy('name')
            ->limit(20)
            ->get();

        if ($ours->count() >= 20) {
            return $ours;
        }

        // The provider is only asked when we have something to add.
        if (! $this->provider->isConfigured()) {
            return $ours;
        }

        $results = $this->provider->search($query, $locality);

        $saved = collect();

        foreach ($results as $result) {
            $place = $this->save->handle($result);

            if ($place !== null) {
                $saved->push($place);
            }
        }

        return $ours->concat($saved)
            ->unique('id')
            ->values();
    }

    /**
     * One place, in as much detail as the provider can give.
     *
     * A place we already have is answered from our own table. The
     * provider is asked only when we do not know the place yet.
     */
    public function details(string $name, string $locality = ''): ?Place
    {
        $name = trim($name);

        if ($name === '') {
            return null;
        }

        $ours = Place::query()
            ->where('name', $name)
            ->when($locality !== '', fn ($builder) => $builder
                ->where(fn ($inner) => $inner
                    ->where('locality', $locality)
                    ->orWhereNull('locality')))
            ->first();

        if ($ours !== null && $ours->isVerified()) {
            return $ours;
        }

        if (! $this->provider->isConfigured()) {
            return $ours;
        }

        $result = $this->provider->details($name, $locality);

        if ($result === null) {
            return $ours;
        }

        $place = $this->save->handle($result);

        return $place ?? $ours;
    }
}
