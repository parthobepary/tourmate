<?php

namespace Database\Factories;

use App\Models\GuideBookingRequest;
use App\Models\GuideProfile;
use App\Models\GuideReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuideReview>
 */
class GuideReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guide_profile_id' => GuideProfile::factory(),
            'user_id' => User::factory(),
            // The review points at a **completed** request. The factory
            // builds one, so a review made with the factory is
            // eligible by construction.
            'guide_booking_request_id' => GuideBookingRequest::factory()->completed(),
            'rating' => fake()->numberBetween(3, 5),
            'body' => fake()->sentence(),
            'is_approved' => true,
            'approved_by' => null,
        ];
    }
}
