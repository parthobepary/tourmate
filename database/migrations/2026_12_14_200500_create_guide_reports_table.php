<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_reports', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('guide_profile_id')->constrained()->cascadeOnDelete();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('reason');
            $table->text('note')->nullable();

            // A report about the *listing* and a **dispute** about a
            // booking request are different things, so they are kept
            // apart. A dispute is about a job that went wrong; a report
            // is about the profile itself.
            $table->string('kind')->default('listing');

            $table->string('status')->default('pending');
            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'kind']);
            $table->index('guide_profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_reports');
    }
};
