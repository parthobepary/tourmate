<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('travel_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // A reply points at the comment it answers. The top-level
            // comments have no parent.
            $table->foreignId('parent_id')->nullable()
                ->constrained('post_comments')->cascadeOnDelete();

            $table->text('body');

            // The author's own text is edited rather than posted again,
            // so the timestamp records when it last changed.
            $table->timestamp('edited_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // A post's comments are read oldest first, so they stack up
            // in the order they were written.
            $table->index(['travel_post_id', 'created_at']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_comments');
    }
};
