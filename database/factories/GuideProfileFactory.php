<?php

namespace Database\Factories;

use App\Models\GuideProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuideProfile>
 */
class GuideProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->name();

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => str($name)->slug()->value().'-'.fake()->unique()->numberBetween(1, 99999),
            'bio' => fake()->paragraph(),
            'photo_url' => null,
            'languages' => fake()->randomElements(GuideProfile::LANGUAGES, 2),
            'destinations' => [fake()->city()],
            'specialities' => fake()->randomElements(GuideProfile::SPECIALITIES, 2),
            'years_experience' => fake()->numberBetween(1, 25),
            'phone' => '+8801'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'whatsapp' => null,
            'rate_min' => 500000,
            'rate_max' => 1500000,
            'currency' => 'BDT',
            // The default is an **unverified** rate, so a guide made
            // with the factory shows no rate at all until a moderator
            // checks it. A test that wants a visible rate says so.
            'rate_verified' => false,
            'rate_verified_at' => null,
            'is_approved' => false,
            'approved_by' => null,
            'approved_at' => null,
            'is_active' => true,
            'rating' => 0,
            'rating_count' => 0,
        ];
    }

    /**
     * A guide a moderator has approved, so it is visible to travellers.
     */
    public function approved(): static
    {
        return $this->state(fn (): array => [
            'is_approved' => true,
            'approved_at' => now(),
        ]);
    }

    /**
     * A guide whose rate a moderator has checked.
     */
    public function withVerifiedRate(): static
    {
        return $this->state(fn (): array => [
            'rate_verified' => true,
            'rate_verified_at' => now(),
        ]);
    }

    /**
     * A guide whose rate nobody has checked. The rate is stored but it
     * is never shown.
     */
    public function withUnverifiedRate(): static
    {
        return $this->state(fn (): array => [
            'rate_verified' => false,
            'rate_verified_at' => null,
        ]);
    }

    /**
     * A guide with no account behind it — added by a moderator on
     * somebody's behalf.
     */
    public function withoutAccount(): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
        ]);
    }
}
