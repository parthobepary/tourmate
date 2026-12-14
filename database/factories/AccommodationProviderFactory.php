<?php

namespace Database\Factories;

use App\Models\AccommodationProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccommodationProvider>
 */
class AccommodationProviderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' '.fake()->randomElement(['Resort', 'Hotel', 'Inn', 'Lodge']);

        return [
            'name' => $name,
            'slug' => str($name)->slug()->value(),
            'website' => 'https://example.com/'.fake()->slug(2),
            'phone' => '+8801'.fake()->numerify('########'),
            'logo_url' => null,
            'address' => fake()->streetAddress(),
            'locality' => fake()->city(),
            'destination' => fake()->city(),
            'latitude' => fake()->latitude(20, 30),
            'longitude' => fake()->longitude(85, 95),
            'is_verified' => true,
            'verified_at' => now(),
            'last_verified_at' => now(),
            'user_id' => null,
        ];
    }

    /**
     * A provider nobody has checked yet.
     */
    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'is_verified' => false,
            'verified_at' => null,
            'last_verified_at' => null,
        ]);
    }

    /**
     * A provider whose details were last checked a long time ago.
     */
    public function stale(): static
    {
        return $this->state(fn (): array => [
            'last_verified_at' => now()->subMonths(4),
        ]);
    }
}
