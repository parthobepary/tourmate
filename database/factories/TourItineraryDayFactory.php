<?php

namespace Database\Factories;

use App\Models\TourItineraryDay;
use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourItineraryDay>
 */
class TourItineraryDayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_plan_id' => TourPlan::factory(),
            'day_number' => fake()->numberBetween(1, 7),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'place' => fake()->city(),
        ];
    }
}
