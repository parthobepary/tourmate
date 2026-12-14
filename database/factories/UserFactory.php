<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'avatar' => null,
            'bio' => fake()->sentences(2, true),
            'phone' => '01'.fake()->numerify('#########'),
            'gender' => fake()->randomElement(User::GENDERS),
            'city' => fake()->randomElement([
                'Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi', 'Barishal',
            ]),
            // A traveller is discoverable by default. The budget is in
            // minor units — paisa — like every other amount.
            'discoverable' => true,
            'travel_style' => fake()->randomElement(User::TRAVEL_STYLES),
            'pace' => fake()->randomElement(User::PACES),
            'budget_min' => fake()->numberBetween(100, 500) * 100,
            'budget_max' => fake()->numberBetween(600, 1500) * 100,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * A traveller who has turned the directory off.
     */
    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'discoverable' => false,
        ]);
    }
}
