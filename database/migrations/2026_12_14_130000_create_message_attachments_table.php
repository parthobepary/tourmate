<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['message_id', 'position']);
        });

        Schema::table('messages', function (Blueprint $table): void {
            // A photo post has no text, so the body has to be able to be
            // empty rather than absent.
            $table->text('body')->nullable()->change();

            // A poll lives on the message. It is always read whole and
            // never filtered by, so a JSON column is the right shape.
            $table->json('meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->dropColumn(['body', 'meta']);
        });

        Schema::dropIfExists('message_attachments');
    }
};
