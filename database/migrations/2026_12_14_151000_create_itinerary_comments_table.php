<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itinerary_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The day the comment is about. A comment can also be about
            // the trip's plan as a whole, in which case this is null.
            $table->foreignId('tour_itinerary_day_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // The stop the comment is about, when it is about one stop.
            $table->foreignId('itinerary_stop_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->text('body');

            // Whether the comment is a suggestion for the plan rather than
            // a remark on it. Suggestions sit in a list the planner can
            // act on; ordinary comments are just talk.
            $table->boolean('is_suggestion')->default(false);

            // Whether the planner has dealt with the suggestion.
            $table->boolean('is_resolved')->default(false);

            $table->timestamps();

            $table->index(['tour_plan_id', 'created_at']);
            $table->index(['tour_itinerary_day_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_comments');
    }
};
