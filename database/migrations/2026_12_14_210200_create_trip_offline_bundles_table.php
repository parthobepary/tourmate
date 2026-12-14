<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_offline_bundles', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // The traveller who made the bundle on their own device.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The trip's own revision, so the client can tell a fresh
            // bundle from a stale one without asking the server.
            $table->string('revision')->nullable();

            // The last time the client told the server it had a bundle.
            $table->timestamp('synced_at')->nullable();

            // When the bundle goes stale. The client expires its cache
            // at the same moment.
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            // One bundle per person per trip.
            $table->unique(['tour_plan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_offline_bundles');
    }
};
