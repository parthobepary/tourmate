<?php

namespace Database\Factories;

use App\Models\TourPhoto;
use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourPhoto>
 */
class TourPhotoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_plan_id' => TourPlan::factory(),
            'path' => 'tour-photos/'.fake()->uuid().'.jpg',
            'position' => fake()->numberBetween(0, 20),
            'width' => fake()->numberBetween(800, 1600),
            'height' => fake()->numberBetween(600, 1200),
        ];
    }
}
