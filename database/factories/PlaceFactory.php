<?php

namespace Database\Factories;

use App\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city().' '.fake()->word();

        return [
            'name' => $name,
            'latitude' => fake()->latitude(20, 30),
            'longitude' => fake()->longitude(85, 95),
            'address' => fake()->streetAddress(),
            'locality' => fake()->city(),
            'category' => fake()->randomElement(['landmark', 'viewpoint', 'restaurant', 'lodging', 'transport']),
            'kind' => Place::KIND_PROVIDER,
            'provider' => 'Example Provider',
            'source_url' => 'https://example.com/places/'.fake()->slug(2),
            'verified_at' => now(),
            'provider_place_id' => 'ex-'.fake()->unique()->numerify('#####'),
        ];
    }

    /**
     * A place somebody wrote, with no position and no source.
     */
    public function userWritten(): static
    {
        return $this->state(fn (): array => [
            'latitude' => null,
            'longitude' => null,
            'address' => null,
            'provider' => null,
            'source_url' => null,
            'verified_at' => null,
            'provider_place_id' => null,
            'kind' => Place::KIND_USER,
        ]);
    }

    /**
     * A place a provider told us about, with a position.
     */
    public function verified(): static
    {
        return $this->state(fn (): array => [
            'kind' => Place::KIND_PROVIDER,
            'verified_at' => now(),
        ]);
    }
}
