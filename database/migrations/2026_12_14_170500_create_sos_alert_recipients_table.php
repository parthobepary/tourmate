<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who was told that somebody pressed the help button.
     *
     * The same rule as a location share: the list is explicit. The
     * person who pressed the button names who to tell, and only those
     * names are here.
     *
     * The row also records whether the person has been told *yet* —
     * a notification is best effort, so the fact that the alert
     * exists is the durable part and the notification is the courtesy.
     */
    public function up(): void
    {
        Schema::create('sos_alert_recipients', function (Blueprint $table): void {
            $table->id();

            // The alert this person was told about.
            $table->foreignId('sos_alert_id')->constrained()->cascadeOnDelete();

            // The person who was told.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Whether they have acknowledged it.
            $table->dateTime('acknowledged_at')->nullable();

            $table->timestamps();

            // A person is told about an alert once.
            $table->unique(['sos_alert_id', 'user_id']);

            // The alerts one person has been told about.
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sos_alert_recipients');
    }
};
