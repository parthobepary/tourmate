<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Did you get there?"
     *
     * A check-in is somebody saying they are safe. It is deliberately
     * simple — one row, one answer, one moment — because the whole
     * point is that it takes one tap when somebody is tired and
     * walking in the dark.
     *
     * The status is one of three things: safe, a problem, or a
     * request for help.
     */
    public function up(): void
    {
        Schema::create('safety_checkins', function (Blueprint $table): void {
            $table->id();

            // The trip the check-in is about.
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // Who checked in.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // 'safe', 'problem' or 'help'.
            $table->string('status');

            // What they want to say, if anything.
            $table->text('note')->nullable();

            // Where they said it from, if they chose to share it. A
            // check-in is not a location share — the position is
            // optional and is only kept for the life of the check-in.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamps();

            // The check-ins of one trip, newest first.
            $table->index(['tour_plan_id', 'created_at']);

            // The last check-in of each person on a trip.
            $table->index(['tour_plan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_checkins');
    }
};
