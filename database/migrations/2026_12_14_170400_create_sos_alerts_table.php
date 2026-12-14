<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Somebody pressed the help button.
     *
     * **This sends no message to anybody outside the app.** There is
     * no integration with an emergency service, and the page says so
     * plainly. What this row is: a record that somebody asked their
     * own group for help, and the list of people they asked.
     *
     * It is kept as a row rather than a broadcast alone, because the
     * person who pressed the button needs to be able to come back and
     * see that it happened.
     */
    public function up(): void
    {
        Schema::create('sos_alerts', function (Blueprint $table): void {
            $table->id();

            // The trip the alert belongs to.
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // Who asked for help.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What they wrote, if anything.
            $table->text('note')->nullable();

            // Where they said it from, if they chose to share it.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Whether the person said they are safe afterwards. An
            // alert that was stood down is not the same as one that
            // was not, and the difference is worth keeping.
            $table->dateTime('resolved_at')->nullable();

            $table->timestamps();

            // The alerts of one trip, newest first.
            $table->index(['tour_plan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sos_alerts');
    }
};
