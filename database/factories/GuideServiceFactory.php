<?php

namespace Database\Factories;

use App\Models\GuideProfile;
use App\Models\GuideService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuideService>
 */
class GuideServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement([
            'Sundarbans boat tour',
            'Old Dhaka walking tour',
            'Sreemangal tea garden walk',
            'Cox\'s Bazar beach day',
            'Sajek valley trek',
            'Chittagong hill trip',
        ]);

        return [
            'guide_profile_id' => GuideProfile::factory(),
            'title' => $title,
            'description' => fake()->paragraph(),
            'duration_minutes' => fake()->numberBetween(120, 720),
            'group_size' => fake()->numberBetween(1, 12),
            'currency' => 'BDT',
            'price_min' => 300000,
            'price_max' => 800000,
            // The price is **not** shown until a moderator has checked
            // it, so the factory leaves it unchecked.
            'price_verified' => false,
            'price_verified_at' => null,
            'position' => 0,
        ];
    }

    /**
     * A service whose price a moderator has checked.
     */
    public function withVerifiedPrice(): static
    {
        return $this->state(fn (): array => [
            'price_verified' => true,
            'price_verified_at' => now(),
        ]);
    }
}
