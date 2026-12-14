<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_estimates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // The budget heading. The same six the expenses use, so an
            // estimate and a receipt of the same kind sit side by side.
            $table->string('category');

            // The estimated amount, in the trip's currency's minor unit.
            // An integer, for the same reason the expenses are.
            $table->unsignedBigInteger('estimated_amount')->default(0);

            // Whether the estimate covers the whole group or one person.
            // A per-person figure is useful next to a group total, so the
            // difference is kept rather than assumed.
            $table->boolean('is_per_person')->default(false);

            $table->text('note')->nullable();

            $table->timestamps();

            // One estimate per category per trip.
            $table->unique(['tour_plan_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_estimates');
    }
};
