<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_services', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('guide_profile_id')->constrained()->cascadeOnDelete();

            // The name of the thing the guide offers — "Sundarbans boat
            // tour", "Old Dhaka walking tour".
            $table->string('title');
            $table->text('description')->nullable();

            // How long it takes, in minutes.
            $table->unsignedInteger('duration_minutes')->nullable();

            // How many people the guide takes at once on this service.
            $table->unsignedInteger('group_size')->nullable();

            $table->string('currency')->default('BDT');

            // What it costs, in the currency's minor units. Verified
            // separately, and never shown until it has been.
            $table->unsignedInteger('price_min')->nullable();
            $table->unsignedInteger('price_max')->nullable();
            $table->boolean('price_verified')->default(false);
            $table->timestamp('price_verified_at')->nullable();

            $table->unsignedInteger('position')->default(0);

            $table->timestamps();

            $table->index(['guide_profile_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_services');
    }
};
