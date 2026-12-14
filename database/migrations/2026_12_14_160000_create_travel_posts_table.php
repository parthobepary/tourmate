<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The trip this post is about. A post may stand on its own —
            // a memory of a day in the hills — so the trip is optional.
            $table->foreignId('tour_plan_id')->nullable()->constrained()->nullOnDelete();

            // The body is a long-form note, and the request allows five
            // thousand characters — so it cannot be a VARCHAR.
            $table->text('body')->nullable();
            $table->string('destination')->nullable();
            $table->date('traveled_on')->nullable();

            // Who may read it.
            //
            //  public    — anybody, signed in or not
            //  followers — the people who follow the author
            //  members   — the author and the travellers on the linked trip
            //  private   — the author alone
            $table->string('visibility')->default('public');

            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // The feed is read newest first, and it is always filtered by
            // visibility, so the two are indexed together.
            $table->index(['visibility', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('tour_plan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_posts');
    }
};
