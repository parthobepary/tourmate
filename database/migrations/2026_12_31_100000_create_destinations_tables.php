<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A destination is a guide to a place, written by whoever went. It
        // is not the `places` table, which holds search results.
        Schema::create('destinations', function (Blueprint $table): void {
            $table->id();
            // Null when somebody without an account wrote it.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contributor_name');
            // For the moderator only. It is never sent to a public page.
            $table->string('contributor_email')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 30);
            $table->string('district', 60);
            $table->string('upazila')->nullable();
            $table->string('address')->nullable();
            $table->string('map_url', 1000)->nullable();
            $table->string('video_url')->nullable();
            $table->text('body');
            $table->string('status', 20)->default('pending');
            $table->string('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();

            $table->index(['status', 'district']);
            $table->index(['status', 'category']);
            $table->index(['status', 'views']);
        });

        Schema::create('destination_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // Something a reader wants to add to a destination that is already up.
        Schema::create('destination_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contributor_name');
            $table->string('contributor_email')->nullable();
            $table->text('body');
            $table->json('photos')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('destination_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->timestamps();

            $table->unique(['destination_id', 'user_id']);
        });

        Schema::create('destination_interests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['destination_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destination_interests');
        Schema::dropIfExists('destination_reviews');
        Schema::dropIfExists('destination_suggestions');
        Schema::dropIfExists('destination_photos');
        Schema::dropIfExists('destinations');
    }
};
