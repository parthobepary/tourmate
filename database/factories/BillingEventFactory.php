<?php

namespace Database\Factories;

use App\Models\BillingEvent;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillingEvent>
 */
class BillingEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // The id is unique — it is what makes the webhook
            // idempotent — so the factory must not repeat it.
            'provider_event_id' => 'evt-'.fake()->unique()->uuid(),
            'provider' => 'manual',
            'type' => 'checkout.completed',
            'subscription_id' => Subscription::factory(),
            'user_id' => User::factory(),
            'status' => BillingEvent::STATUS_APPLIED,
            'amount' => 99000,
            'currency' => 'BDT',
            'payload' => [],
            'note' => null,
        ];
    }

    /**
     * An event that had been seen before.
     */
    public function duplicate(): static
    {
        return $this->state(fn (): array => [
            'status' => BillingEvent::STATUS_DUPLICATE,
        ]);
    }

    /**
     * An event that could not be applied.
     */
    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => BillingEvent::STATUS_FAILED,
            'note' => 'The signature did not match.',
        ]);
    }
}
