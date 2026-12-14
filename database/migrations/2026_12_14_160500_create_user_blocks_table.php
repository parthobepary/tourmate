<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_blocks', function (Blueprint $table): void {
            $table->id();

            // The person who did the blocking.
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();

            // The person who is blocked.
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['blocker_id', 'blocked_id']);

            // The list of people somebody has blocked is read on every
            // feed query, so that direction is indexed.
            $table->index(['blocker_id', 'blocked_id']);
            $table->index('blocked_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_blocks');
    }
};
