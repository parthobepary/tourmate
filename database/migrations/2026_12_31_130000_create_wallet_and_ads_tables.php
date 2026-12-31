<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('image');
            $table->string('link', 500);
            $table->unsignedSmallInteger('days');
            $table->unsignedBigInteger('price');
            $table->string('status', 20)->default('pending');
            $table->string('review_note')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'ends_at']);
        });

        // The ledger. The balance is the sum of the approved rows and is
        // never stored anywhere else, so the two cannot disagree.
        Schema::create('wallet_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            // In paisa. Money in is positive, money out is negative.
            $table->bigInteger('amount');
            $table->string('status', 20)->default('pending');
            $table->string('method', 20)->nullable();
            $table->string('sender', 40)->nullable();
            $table->string('reference', 60)->nullable();
            $table->foreignId('ad_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['method', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('ads');
    }
};
