<?php

namespace Database\Factories;

use App\Models\TourPlan;
use App\Models\TourTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourTask>
 */
class TourTaskFactory extends Factory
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
            'assigned_to' => null,
            'due_date' => fake()->boolean(50) ? fake()->dateTimeBetween('+1 day', '+2 weeks')->format('Y-m-d') : null,
            'is_done' => false,
            'position' => fake()->numberBetween(0, 20),
        ];
    }

    /**
     * A task somebody has claimed.
     */
    public function claimed(?int $byUserId = null): static
    {
        return $this->state(fn (): array => [
            'assigned_to' => $byUserId ?? User::factory(),
        ]);
    }
}
