<?php

namespace Database\Factories;

use App\Models\BusProvider;
use App\Models\BusService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusService>
 */
class BusServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fareMin = fake()->numberBetween(300, 1500);

        return [
            'provider_id' => BusProvider::factory(),
            'from_terminal' => fake()->randomElement([
                'Dhaka',
                'Chattogram',
                'Sylhet',
                'Khulna',
                'Rajshahi',
            ]),
            'to_terminal' => fake()->randomElement([
                'Chattogram',
                'Dhaka',
                'Sreemangal',
                'Rangpur',
                "Cox's Bazar",
            ]),
            'departure_time' => fake()->dateTimeBetween('+1 day', '+30 days')->format('H:i:00'),
            'duration_minutes' => fake()->numberBetween(120, 640),
            'class' => fake()->randomElement(BusService::CLASSES),
            'fare_min' => $fareMin,
            'fare_max' => $fareMin + fake()->numberBetween(100, 600),
            'source_url' => 'https://example.com/routes',
            'last_verified_at' => now()->subDays(fake()->numberBetween(0, 40)),
        ];
    }
}
