<?php

namespace Database\Factories;

use App\Models\TourPlan;
use App\Models\TripDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TripDocument>
 */
class TripDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_plan_id' => TourPlan::factory(),
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'label' => null,
            'category' => TripDocument::CATEGORY_TICKET,
            // The path is generated, exactly as it is in the app — the
            // client never names the file.
            'path' => 'trip-documents/'.Str::uuid()->toString().'.pdf',
            'original_name' => 'document.pdf',
            'size' => fake()->numberBetween(20_000, 900_000),
            'mime_type' => 'application/pdf',
            // The default is **not** sensitive and **not** cached
            // offline. A test that wants either says so.
            'is_sensitive' => false,
            'is_offline_enabled' => false,
        ];
    }

    /**
     * A ticket or a booking confirmation — the ordinary case.
     */
    public function ticket(): static
    {
        return $this->state(fn (): array => [
            'category' => TripDocument::CATEGORY_TICKET,
            'is_sensitive' => false,
        ]);
    }

    /**
     * A passport, a visa or an identity document.
     *
     * **Sensitive.** The offline layer will not cache one of these by
     * default, and the vault says so.
     */
    public function identity(): static
    {
        return $this->state(fn (): array => [
            'category' => TripDocument::CATEGORY_IDENTITY,
            'is_sensitive' => true,
        ]);
    }

    /**
     * A document the traveller has asked to have available offline.
     */
    public function offlineEnabled(): static
    {
        return $this->state(fn (): array => [
            'is_offline_enabled' => true,
        ]);
    }
}
