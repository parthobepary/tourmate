<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            // A system message has no sender, so this one is nullable. The
            // table is named explicitly: constrained() would otherwise infer
            // "senders" from the column name.
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->string('type')->default('text');
            $table->timestamps();

            // The room's messages are read newest-last.
            $table->index(['conversation_id', 'created_at']);

            // The unread count is messages in a room after the member's
            // last_read_at.
            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
