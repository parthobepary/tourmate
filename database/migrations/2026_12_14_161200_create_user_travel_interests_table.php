<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The things a traveller says they are into.
     *
     * A pivot rather than a JSON column, because the interests are
     * filtered by: a person looking for somebody who likes hiking and
     * photography asks the database, not PHP.
     *
     * The list of interests itself is free text and lives on the user —
     * the trip's own categories are a different thing and are not
     * shared with these.
     */
    public function up(): void
    {
        Schema::create('user_travel_interests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('interest');
            $table->timestamps();

            // The same interest twice on one profile is one interest.
            $table->unique(['user_id', 'interest']);
            $table->index('interest');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_travel_interests');
    }
};
