<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    protected $model = Message::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'sender_id' => User::factory(),
            'body' => fake()->sentence(),
            'type' => Message::TYPE_TEXT,
        ];
    }

    /**
     * A system note, such as somebody joining the trip.
     */
    public function system(): static
    {
        return $this->state(fn (): array => [
            'sender_id' => null,
            'type' => Message::TYPE_SYSTEM,
        ]);
    }
}
