<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The traveller's own list of places they want to go.
     *
     * This is the wishlist: somewhere to keep the places somebody found
     * while browsing, before the place they are put on a trip. It is
     * private to the traveller who made it.
     */
    public function up(): void
    {
        Schema::create('saved_places', function (Blueprint $table): void {
            $table->id();

            // The traveller who saved it.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The place they saved.
            $table->foreignId('place_id')->constrained()->cascadeOnDelete();

            // A note to themselves — "the tea stall on the way up".
            $table->string('note')->nullable();

            $table->timestamps();

            // A place is saved once.
            $table->unique(['user_id', 'place_id']);

            // One traveller's list, newest first.
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_places');
    }
};
