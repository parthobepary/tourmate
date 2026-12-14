<?php

namespace Database\Factories;

use App\Models\TravelPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TravelPost>
 */
class TravelPostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tour_plan_id' => null,
            'body' => fake()->paragraph(),
            'destination' => fake()->randomElement([
                'Sajek, Bandarban',
                'Cox\'s Bazar',
                'Sreemangal, Moulvibazar',
                'Saint Martin\'s Island',
                'Sundarbans, Khulna',
            ]),
            'traveled_on' => fake()->dateTimeBetween('-6 months', '-1 day')->format('Y-m-d'),
            'visibility' => TravelPost::VISIBILITY_PUBLIC,
        ];
    }

    /**
     * A post only the author's followers may read.
     */
    public function followersOnly(): static
    {
        return $this->state(fn (): array => [
            'visibility' => TravelPost::VISIBILITY_FOLLOWERS,
        ]);
    }

    /**
     * A post only the author may read.
     */
    public function private(): static
    {
        return $this->state(fn (): array => [
            'visibility' => TravelPost::VISIBILITY_PRIVATE,
        ]);
    }

    /**
     * A post about a trip.
     */
    public function forTrip(int|\App\Models\TourPlan $tour): static
    {
        return $this->state(fn (): array => [
            'tour_plan_id' => $tour instanceof \App\Models\TourPlan ? $tour->id : $tour,
        ]);
    }
}
