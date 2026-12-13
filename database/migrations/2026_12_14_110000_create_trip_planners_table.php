<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_planners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('planner');
            $table->timestamps();

            // One row per person per trip — somebody cannot be added twice.
            $table->unique(['tour_plan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_planners');
    }
};
