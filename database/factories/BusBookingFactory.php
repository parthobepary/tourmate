<?php

namespace Database\Factories;

use App\Models\BusBooking;
use App\Models\BusProvider;
use App\Models\BusService;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusBooking>
 */
class BusBookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bus_service_id' => BusService::factory(),
            'provider_id' => null,
            'status' => BusBooking::STATUS_PLANNED,
            'travel_date' => now()->addDays(fake()->numberBetween(1, 30))->toDateString(),
            'seats' => fake()->numberBetween(1, 4),
            'reference' => null,
            'notes' => null,
        ];
    }

    /**
     * The booking points at one service, and the provider is that service's
     * operator — the two must not be chosen independently.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (BusBooking $booking): void {
            $service = $booking->busService;

            if ($service) {
                $booking->provider_id = $service->provider_id;
            }
        });
    }

    /**
     * A booking that has been made, with the traveller's own code on it.
     */
    public function booked(): static
    {
        return $this->state(fn (): array => [
            'status' => BusBooking::STATUS_BOOKED,
            'reference' => strtoupper(fake()->bothify('REF-####-????')),
        ]);
    }
}
