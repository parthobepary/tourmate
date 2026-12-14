<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');

            // The amount in the currency's minor unit — paisa for the taka.
            // An integer, never a float: a float cannot represent most
            // decimal amounts exactly, and a balance that goes through
            // one ends up a fraction of a paisa out.
            $table->unsignedBigInteger('amount');

            // One currency per trip, so a balance never mixes two.
            $table->string('currency', 3)->default('BDT');

            $table->string('category')->default('other');
            $table->date('spent_on');
            $table->text('note')->nullable();

            // The receipt is on a private disk, so it is never a public
            // URL. It is served through an authorized download route.
            $table->string('receipt_path')->nullable();
            $table->string('receipt_name')->nullable();
            $table->unsignedInteger('receipt_size')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // The expense list is always a trip's own expenses, newest
            // first.
            $table->index(['tour_plan_id', 'spent_on']);
            $table->index(['tour_plan_id', 'category']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_expenses');
    }
};
