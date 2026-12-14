<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Somebody is sharing where they are, for a while.
     *
     * **One row per share, not a history.** A share holds the latest
     * position and an expiry. Each update overwrites the position
     * rather than appending to it, because a trail of where somebody
     * has been is exactly the thing that must not accumulate.
     *
     * The expiry is set by the server, never by the browser. A client
     * that sends a timestamp in the past gets a share that is already
     * over.
     */
    public function up(): void
    {
        Schema::create('location_shares', function (Blueprint $table): void {
            $table->id();

            // The trip this share belongs to. A share is always about
            // a trip — it is the group that is being kept informed.
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // Whose location this is.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Where they are, as a point on the earth. The precision
            // is deliberately coarse: four decimal places is about
            // eleven metres, and a person walking along a road does
            // not need the exact metre.
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            // How accurate the reading is, in metres. A phone that
            // knows its position from the cell tower is not as precise
            // as one with a satellite fix, and saying so is honest.
            $table->unsignedInteger('accuracy_meters')->nullable();

            // The name of the place, if the browser knew one. It is a
            // hint for the reader, not a verified address.
            $table->string('place_label')->nullable();

            // When the share ends. The server sets it, and every read
            // filters on it — so a share that nobody stopped still
            // ends by itself.
            $table->dateTime('expires_at');

            // When the traveller stopped it by hand, as opposed to it
            // running out. The two are different and the reader is
            // told which happened.
            $table->dateTime('stopped_at')->nullable();

            $table->timestamps();

            // The shares of one trip that are still running.
            $table->index(['tour_plan_id', 'expires_at']);

            // A person has at most one live share on a trip.
            $table->unique(['tour_plan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_shares');
    }
};
