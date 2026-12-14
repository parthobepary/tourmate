<?php

namespace Database\Factories;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppNotification>
 */
class AppNotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement([
            'interest.received',
            'message.sent',
            'post.liked',
            'task.updated',
        ]);

        return [
            'user_id' => User::factory(),
            // The category is drawn from the ones whose email is on by
            // default, so a factory-made notification behaves like a
            // real one and is not silently un-mailed.
            'category' => fake()->randomElement(AppNotification::EMAIL_CATEGORIES),
            'type' => $type,
            'title' => fake()->sentence(3),
            'body' => fake()->sentence(),
            'url' => '/dashboard',
            'actor_id' => null,
            'subject_type' => null,
            'subject_id' => null,
            // The key is what makes the write idempotent, so it has to
            // be unique per row or the factory would trip the index.
            'dedupe_key' => 'factory-'.fake()->unique()->uuid(),
            'read_at' => null,
            'emailed_at' => null,
        ];
    }

    /**
     * A notification nobody has read.
     */
    public function unread(): static
    {
        return $this->state(fn (): array => ['read_at' => null]);
    }

    /**
     * A notification somebody has read.
     */
    public function read(): static
    {
        return $this->state(fn (): array => ['read_at' => now()]);
    }
}
