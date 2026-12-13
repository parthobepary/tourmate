<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();

            // The gallery is read in position order for one trip.
            $table->index(['tour_plan_id', 'position']);
        });

        Schema::create('tour_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('note')->nullable();
            $table->boolean('is_done')->default(false);
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['tour_plan_id', 'position']);
        });

        Schema::create('tour_itinerary_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('place')->nullable();
            $table->timestamps();

            // A trip has one entry per day, so the day number is unique
            // within the trip.
            $table->unique(['tour_plan_id', 'day_number']);
        });

        Schema::create('tour_places', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('note')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['tour_plan_id', 'position']);
        });

        Schema::create('tour_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('note')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->boolean('is_done')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['tour_plan_id', 'position']);

            // "What is left for me" is a real query, not a scan.
            $table->index('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_tasks');
        Schema::dropIfExists('tour_places');
        Schema::dropIfExists('tour_itinerary_days');
        Schema::dropIfExists('tour_checklist_items');
        Schema::dropIfExists('tour_photos');
    }
};
