<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => Conversation::TYPE_GROUP,
            'tour_plan_id' => null,
            'name' => fake()->words(3, true),
            'avatar' => null,
            'last_message_at' => null,
        ];
    }

    /**
     * The group chat that belongs to a trip.
     */
    public function forTour(TourPlan $tour): static
    {
        return $this->state(fn (): array => [
            'type' => Conversation::TYPE_GROUP,
            'tour_plan_id' => $tour->id,
            'name' => $tour->title,
        ]);
    }

    /**
     * A private chat between two people.
     */
    public function direct(): static
    {
        return $this->state(fn (): array => [
            'type' => Conversation::TYPE_DIRECT,
            'tour_plan_id' => null,
            'name' => null,
        ]);
    }
}
