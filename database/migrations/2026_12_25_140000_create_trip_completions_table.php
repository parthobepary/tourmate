<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who actually travelled on a finished trip.
     *
     * A row here is the record that one person saw one trip through, and
     * it is what the completion figure on a profile is counted from. It
     * is deliberately not derived from membership: somebody can be
     * accepted onto a trip and then not go, and a trust number that
     * could not tell those two apart would not be worth showing.
     */
    public function up(): void
    {
        Schema::create('trip_completions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The planner who confirmed it. A record of who vouched for
            // the attendance, so it is not an anonymous claim.
            $table->foreignId('confirmed_by_id')->constrained('users')->cascadeOnDelete();

            $table->timestamps();

            // One person completes one trip once. The unique key is what
            // stops a trip being completed twice and double-counting
            // everybody on it.
            $table->unique(['tour_plan_id', 'user_id']);

            // The profile counts a person's completions.
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_completions');
    }
};
