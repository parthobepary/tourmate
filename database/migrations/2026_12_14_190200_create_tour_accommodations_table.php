<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The table is named for the model, `TourAccommodation`, so the
        // relation on `TourPlan` resolves it without an override.
        Schema::create('tour_accommodations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accommodation_listing_id')->constrained()->cascadeOnDelete();

            // The group's own note about this property — "the one with
            // the big balcony", "check the weekend rate".
            $table->text('note')->nullable();

            // The group's own order. The first is the one they like most.
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();

            // A property is short-listed once per trip.
            $table->unique(['tour_plan_id', 'accommodation_listing_id']);
            $table->index(['tour_plan_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_accommodations');
    }
};
