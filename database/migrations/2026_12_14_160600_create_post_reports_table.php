<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What was reported. A report is about a post, a comment or
            // a person, and only one of the three is set.
            $table->foreignId('travel_post_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('post_comment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->cascadeOnDelete();

            // Why it was reported.
            $table->string('reason')->default('other');
            $table->text('note')->nullable();

            // What the moderator did about it: pending, acted on, or
            // dismissed.
            $table->string('status')->default('pending');

            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('reported_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_reports');
    }
};
