<?php

namespace Database\Factories;

use App\Models\AccommodationListing;
use App\Models\AccommodationProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccommodationListing>
 */
class AccommodationListingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' '.fake()->randomElement(['Resort', 'Hotel', 'Cottage', 'Lodge']);

        return [
            'accommodation_provider_id' => AccommodationProvider::factory(),
            'name' => $name,
            'slug' => str($name)->slug()->value(),
            'type' => fake()->randomElement(AccommodationListing::TYPES),
            'address' => fake()->streetAddress(),
            'locality' => fake()->city(),
            'destination' => fake()->city(),
            'latitude' => fake()->latitude(20, 30),
            'longitude' => fake()->longitude(85, 95),
            'description' => fake()->paragraph(),
            'amenities' => fake()->randomElements(AccommodationListing::AMENITIES, 4),
            'photos' => [],
            'capacity' => fake()->numberBetween(2, 40),
            'price_min' => 400000,
            'price_max' => 900000,
            'currency' => 'BDT',
            // The default is an **unverified** price, so a listing made
            // with the factory shows no price at all until a moderator
            // checks it. A test that wants a visible price says so.
            'price_verified' => false,
            'price_verified_at' => null,
            'booking_url' => 'https://example.com/book',
            'is_sponsored' => false,
            'is_approved' => false,
            'approved_by' => null,
            'approved_at' => null,
            'is_active' => true,
            'rating' => fake()->randomFloat(1, 3, 5),
            'rating_count' => fake()->numberBetween(0, 120),
        ];
    }

    /**
     * A listing a moderator has approved, so it is visible to travellers.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => [
            'is_approved' => true,
            'approved_at' => now(),
        ]);
    }

    /**
     * A listing whose price a moderator has checked.
     */
    public function withVerifiedPrice(): static
    {
        return $this->state(fn (): array => [
            'price_verified' => true,
            'price_verified_at' => now(),
        ]);
    }

    /**
     * A listing whose price nobody has checked. The price is stored but
     * it is never shown.
     */
    public function withUnverifiedPrice(): static
    {
        return $this->state(fn (): array => [
            'price_verified' => false,
            'price_verified_at' => null,
        ]);
    }

    /**
     * A paid placement.
     */
    public function sponsored(): static
    {
        return $this->state(fn (): array => [
            'is_sponsored' => true,
        ]);
    }

    /**
     * A property we know of but cannot place on a map.
     */
    public function withoutPosition(): static
    {
        return $this->state(fn (): array => [
            'latitude' => null,
            'longitude' => null,
        ]);
    }
}
