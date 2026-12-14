<?php

namespace Database\Factories;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourPlan>
 */
class TourPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->catchPhrase();

        $startDate = fake()->dateTimeBetween('+1 week', '+2 months');

        return [
            'user_id' => User::factory(),
            'title' => $title,
            'slug' => TourPlan::makeSlug($title),
            'destination' => fake()->randomElement([
                'Sajek, Bandarban',
                'Cox\'s Bazar',
                'Sreemangal, Moulvibazar',
                'Saint Martin\'s Island',
                'Sundarbans, Khulna',
                'Teknaf, Cox\'s Bazar',
                'Bandarban',
                'Rangpur',
            ]),
            'departure_from' => fake()->randomElement([
                'Dhaka',
                'Chattogram',
                'Sylhet',
                'Comilla',
            ]),
            'description' => fake()->paragraph(),
            'start_date' => $startDate->format('Y-m-d'),
            // The trip always ends after it starts.
            'end_date' => (clone $startDate)->modify('+'.fake()->numberBetween(1, 5).' days')->format('Y-m-d'),
            'budget_min' => fake()->numberBetween(2000, 8000),
            'budget_max' => fake()->numberBetween(9000, 25000),
            'max_members' => fake()->numberBetween(4, 12),
            'status' => TourPlan::STATUS_OPEN,
            // A trip is findable by default. A trip the planner kept out
            // of the list has to say so.
            'visibility' => TourPlan::VISIBILITY_PUBLIC,
            'trip_type' => fake()->randomElement(TourPlan::TYPES),
        ];
    }

    /**
     * A trip that is kept out of the browse list. It still has a link.
     */
    public function listed(): static
    {
        return $this->state(fn (): array => ['visibility' => TourPlan::VISIBILITY_LISTED]);
    }

    /**
     * A trip that has already departed.
     */
    public function past(): static
    {
        return $this->state(fn (): array => [
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->subMonth()->addDays(3)->toDateString(),
        ]);
    }

    /**
     * A trip that is no longer taking applicants.
     */
    public function closed(): static
    {
        return $this->state(fn (): array => ['status' => TourPlan::STATUS_CLOSED]);
    }
}
