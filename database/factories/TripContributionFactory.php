<?php

namespace Database\Factories;

use App\Models\TourPlan;
use App\Models\TripContribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripContribution>
 */
class TripContributionFactory extends Factory
{
    protected $model = TripContribution::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $user = User::factory();

        return [
            'tour_plan_id' => TourPlan::factory(),
            'user_id' => $user,
            // By default the person who put the money in wrote it down
            // themselves. A trip with a treasurer overrides this.
            'recorded_by_id' => $user,
            // Whole taka, in minor units — the sort of round figure a
            // group actually collects.
            'amount' => fake()->numberBetween(5, 50) * 100 * 100,
            'currency' => 'BDT',
            'method' => fake()->randomElement(TripContribution::METHODS),
            'paid_on' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'note' => null,
        ];
    }

    /**
     * Money a particular person put into a particular trip.
     */
    public function from(TourPlan $tour, User $user): static
    {
        return $this->state(fn (): array => [
            'tour_plan_id' => $tour->id,
            'user_id' => $user->id,
            'recorded_by_id' => $user->id,
            'currency' => $tour->currency ?: 'BDT',
        ]);
    }
}
