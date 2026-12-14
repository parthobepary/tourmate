<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_booking_requests', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('guide_profile_id')->constrained()->cascadeOnDelete();

            // The traveller who asked. This is the person who may write
            // a review afterwards, and the person the guide replies to.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The trip the request is about, when it is about one.
            $table->foreignId('tour_plan_id')->nullable()->constrained()->cascadeOnDelete();

            // The service the traveller asked about.
            $table->foreignId('guide_service_id')->nullable()->constrained()->nullOnDelete();

            $table->date('travel_date')->nullable();
            $table->unsignedSmallInteger('party_size')->default(1);

            $table->string('message')->nullable();

            // The status is **explicit** and every change is recorded in
            // `guide_booking_request_events`, so the history of a
            // request can be read back.
            $table->string('status')->default('requested');

            // The guide's reply, and when they answered.
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();

            // The traveller's answer to the guide.
            $table->text('traveller_response')->nullable();
            $table->timestamp('traveller_responded_at')->nullable();

            // When the traveller says the job was done. **Only this**
            // makes the request *completed*, and only a completed
            // request can earn a review.
            $table->timestamp('completed_at')->nullable();

            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(['guide_profile_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['tour_plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_booking_requests');
    }
};
