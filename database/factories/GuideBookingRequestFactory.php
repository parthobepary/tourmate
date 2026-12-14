<?php

namespace Database\Factories;

use App\Models\GuideBookingRequest;
use App\Models\GuideProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuideBookingRequest>
 */
class GuideBookingRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guide_profile_id' => GuideProfile::factory(),
            'user_id' => User::factory(),
            'tour_plan_id' => null,
            'guide_service_id' => null,
            'travel_date' => now()->addDays(7)->toDateString(),
            'party_size' => fake()->numberBetween(1, 8),
            'message' => fake()->sentence(),
            'status' => GuideBookingRequest::STATUS_REQUESTED,
            'response' => null,
            'responded_at' => null,
            'traveller_response' => null,
            'traveller_responded_at' => null,
            'completed_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ];
    }

    /**
     * A request the guide has accepted.
     */
    public function accepted(): static
    {
        return $this->state(fn (): array => [
            'status' => GuideBookingRequest::STATUS_ACCEPTED,
            'response' => 'Yes, I can take you that day.',
            'responded_at' => now(),
        ]);
    }

    /**
     * A request the guide has declined.
     */
    public function declined(): static
    {
        return $this->state(fn (): array => [
            'status' => GuideBookingRequest::STATUS_DECLINED,
            'response' => 'I am not free that day.',
            'responded_at' => now(),
        ]);
    }

    /**
     * A request the traveller has confirmed was done.
     *
     * **Only this earns the right to write a review.**
     */
    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => GuideBookingRequest::STATUS_COMPLETED,
            'response' => 'See you then.',
            'responded_at' => now()->subDay(),
            'completed_at' => now(),
        ]);
    }

    /**
     * A request that was called off.
     */
    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => GuideBookingRequest::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => 'The weather was bad.',
        ]);
    }
}
