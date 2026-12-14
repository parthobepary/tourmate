<?php

namespace Database\Factories;

use App\Models\TourChecklistItem;
use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourChecklistItem>
 */
class TourChecklistItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_plan_id' => TourPlan::factory(),
            'title' => fake()->sentence(3),
            'note' => fake()->boolean(40) ? fake()->sentence() : null,
            'is_done' => false,
            'done_by' => null,
            'position' => fake()->numberBetween(0, 20),
        ];
    }

    /**
     * An item somebody has already ticked off.
     */
    public function done(?int $byUserId = null): static
    {
        return $this->state(fn (): array => [
            'is_done' => true,
            'done_by' => $byUserId,
        ]);
    }
}
