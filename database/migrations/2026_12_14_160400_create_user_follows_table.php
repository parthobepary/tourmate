<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_follows', function (Blueprint $table): void {
            $table->id();

            // The person who is following.
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();

            // The person being followed.
            $table->foreignId('followed_id')->constrained('users')->cascadeOnDelete();

            $table->timestamps();

            // A person follows another person once. The constraint lives
            // in the database, so two clicks landing together cannot both
            // succeed.
            $table->unique(['follower_id', 'followed_id']);

            // The list of people a person follows is read far more often
            // than the reverse, so that direction is indexed.
            $table->index(['followed_id', 'follower_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_follows');
    }
};
