<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plan = Subscription::factory()->state(['plan' => 'premium']);

        return [
            'user_id' => User::factory(),
            'plan' => 'premium',
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now()->subDay(),
            // The period has not run out, so the subscription is paid.
            'ends_at' => now()->addMonth(),
            'cancelled_at' => null,
            'provider' => 'manual',
            'provider_reference' => 'ref-'.fake()->unique()->uuid(),
            'payment_failed_at' => null,
            // The price is in minor units — paisa — like every other
            // amount in this project.
            'price' => 99000,
            'currency' => 'BDT',
        ];
    }

    /**
     * A subscription on the trial, with nothing paid.
     */
    public function trialing(): static
    {
        return $this->state(fn (): array => [
            'status' => Subscription::STATUS_TRIALING,
            'price' => 0,
            'starts_at' => now(),
            'ends_at' => now()->addDays(14),
        ]);
    }

    /**
     * A subscription whose payment failed, inside the grace period.
     */
    public function inGrace(): static
    {
        return $this->state(fn (): array => [
            'status' => Subscription::STATUS_GRACE,
            'payment_failed_at' => now()->subDays(2),
        ]);
    }

    /**
     * A subscription whose payment failed and whose grace period has
     * run out.
     */
    public function pastDue(): static
    {
        return $this->state(fn (): array => [
            'status' => Subscription::STATUS_PAST_DUE,
            'payment_failed_at' => now()->subDays(30),
        ]);
    }

    /**
     * A subscription the person has cancelled. The paid period has
     * not run out yet.
     */
    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => Subscription::STATUS_CANCELLED,
            'cancelled_at' => now()->subDay(),
            'ends_at' => now()->addDays(20),
        ]);
    }

    /**
     * A subscription whose paid period has run out.
     */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => Subscription::STATUS_EXPIRED,
            'ends_at' => now()->subDay(),
        ]);
    }
}
