<?php

use App\Models\TourPlan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('destination')->index();
            $table->string('departure_from')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->date('start_date')->index();
            $table->date('end_date');
            $table->unsignedInteger('budget_min')->nullable();
            $table->unsignedInteger('budget_max')->nullable();
            $table->unsignedSmallInteger('max_members')->default(8);
            $table->string('status')->default(TourPlan::STATUS_OPEN);
            $table->timestamps();
            $table->softDeletes();

            // A user's own trips are always filtered by user_id and ordered
            // by start_date. With only a standalone start_date index SQLite
            // scans the whole table for that query; this composite index
            // turns it into a search.
            $table->index(['user_id', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_plans');
    }
};
