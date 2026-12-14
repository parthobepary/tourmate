<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accommodation_listing_reports', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('accommodation_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Why the listing was reported.
            $table->string('reason');

            // Anything the reporter wanted to add.
            $table->text('note')->nullable();

            $table->string('status')->default('pending');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('accommodation_listing_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodation_listing_reports');
    }
};
