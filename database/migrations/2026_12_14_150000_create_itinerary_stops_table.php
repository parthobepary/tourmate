<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itinerary_stops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_itinerary_day_id')->constrained()->cascadeOnDelete();

            // The stop's name. "Boat to the island", "Lunch at the stall".
            $table->string('title');

            // Where the stop is. This is a name the group wrote, not a
            // verified place id — there is no trusted place catalogue in
            // this project, so the app never pretends one of these is a
            // confirmed location.
            $table->string('place')->nullable();

            // The planned start and end, as times on the day.
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();

            // How long the stop is meant to take, in minutes. This is the
            // group's own estimate, not a fact about the place.
            $table->unsignedInteger('duration_minutes')->nullable();

            $table->text('note')->nullable();

            // The estimated cost of this stop, in the trip's currency's
            // minor unit. An estimate, and kept apart from the recorded
            // expenses on purpose.
            $table->unsignedBigInteger('estimated_cost')->nullable();

            // Which budget heading the estimate belongs under.
            $table->string('category')->default('other');

            // The stop's place in the day. The stops are ordered by this,
            // and a stop the group moves up or down takes this with it.
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();

            $table->index(['tour_itinerary_day_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_stops');
    }
};
