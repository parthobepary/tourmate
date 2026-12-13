<?php

namespace Database\Factories;

use App\Models\BusProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BusProvider>
 */
class BusProviderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' Travels';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'booking_url_template' => 'https://example.com/book?from={from}&to={to}&date={date}',
            'phone' => '+880 1'.fake()->numerify('#########'),
            'logo_url' => null,
        ];
    }
}
