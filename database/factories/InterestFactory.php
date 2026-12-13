<?php

namespace Database\Factories;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interest>
 */
class InterestFactory extends Factory
{
    protected $model = Interest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_plan_id' => TourPlan::factory(),
            'user_id' => User::factory(),
            'message' => fake()->optional()->sentence(10),
            'status' => Interest::STATUS_PENDING,
            'responded_at' => null,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => [
            'status' => Interest::STATUS_ACCEPTED,
            'responded_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => Interest::STATUS_REJECTED,
            'responded_at' => now(),
        ]);
    }
}
