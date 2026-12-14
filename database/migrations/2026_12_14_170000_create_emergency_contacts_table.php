<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The people to call if something goes wrong.
     *
     * These are optional and they are private. A traveller may name
     * nobody at all, and a contact is only ever shown to the people
     * the traveller has chosen — never on a public profile, never in
     * the traveller directory, and never to somebody who is merely
     * on the same trip.
     */
    public function up(): void
    {
        Schema::create('emergency_contacts', function (Blueprint $table): void {
            $table->id();

            // Whose contact this is.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What they are called.
            $table->string('name');

            // How to reach them. The phone number is what a person
            // dials in an emergency, so it is stored as written and
            // never normalised — a number that a person cannot read
            // is no use at all.
            $table->string('phone', 32);

            // The relation to the traveller — "mother", "friend" — so
            // somebody reading the list knows who to expect.
            $table->string('relationship')->nullable();

            // The order they should be tried in. The first one is the
            // one that matters, so it is an explicit column rather
            // than the row's age.
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();

            // The contacts of one traveller, in the order to try them.
            $table->index(['user_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_contacts');
    }
};
