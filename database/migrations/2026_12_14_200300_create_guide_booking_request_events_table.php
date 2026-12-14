<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_booking_request_events', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('guide_booking_request_id')->constrained()->cascadeOnDelete();

            // Who made the change — the guide or the traveller.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // The state before and after, so the history reads as a
            // sequence rather than as a list of labels.
            $table->string('from_status')->nullable();
            $table->string('to_status');

            $table->text('note')->nullable();

            $table->timestamps();

            // The index is named by hand: the generated name would be
            // 76 characters, and MySQL's limit is 64.
            $table->index(['guide_booking_request_id', 'created_at'], 'guide_request_events_request_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_booking_request_events');
    }
};
