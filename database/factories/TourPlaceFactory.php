<?php

namespace Database\Factories;

use App\Models\TourPlace;
use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourPlace>
 */
class TourPlaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_plan_id' => TourPlan::factory(),
            'name' => fake()->city().' '.fake()->word(),
            'note' => fake()->boolean(40) ? fake()->sentence() : null,
            'position' => fake()->numberBetween(0, 20),
            'place_id' => null,
            'latitude' => null,
            'longitude' => null,
            'verified_at' => null,
        ];
    }

    /**
     * A place the group picked from the search, so it has a position.
     */
    public function withPosition(): static
    {
        return $this->state(fn (): array => [
            'latitude' => fake()->latitude(20, 30),
            'longitude' => fake()->longitude(85, 95),
        ]);
    }
}
