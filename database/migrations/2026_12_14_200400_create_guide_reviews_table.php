<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_reviews', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('guide_profile_id')->constrained()->cascadeOnDelete();

            // The traveller who wrote it.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The request that earns the right to write it. A review
            // **must** point at a completed request — the column is not
            // nullable, so a review without one cannot be written.
            $table->foreignId('guide_booking_request_id')->constrained()->cascadeOnDelete();

            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();

            // Whether a moderator has looked at it.
            $table->boolean('is_approved')->default(true);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // One review per request. A traveller cannot review the
            // same job twice.
            $table->unique('guide_booking_request_id');

            $table->index(['guide_profile_id', 'is_approved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_reviews');
    }
};
