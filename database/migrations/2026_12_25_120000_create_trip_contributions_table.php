<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_contributions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // Whose money it is. This is not necessarily whoever typed
            // the row in — one person usually keeps the book for the
            // whole group.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Who wrote it down. A ledger anyone may add to is only
            // trustworthy if it records who added what.
            $table->foreignId('recorded_by_id')->constrained('users')->cascadeOnDelete();

            // Minor units, like an expense — paisa for the taka. Never a
            // float: the fund has to reconcile against the spending to
            // the paisa, and a float cannot hold most decimal amounts
            // exactly.
            $table->unsignedBigInteger('amount');

            // One currency per trip, so the fund and the spending can be
            // compared without a conversion.
            $table->string('currency', 3)->default('BDT');

            // How the money changed hands. It is what makes the book
            // checkable against a bKash statement later.
            $table->string('method')->default('cash');

            $table->date('paid_on');
            $table->text('note')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // The fund is always read as one trip's book, newest first,
            // and totalled per person.
            $table->index(['tour_plan_id', 'paid_on']);
            $table->index(['tour_plan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_contributions');
    }
};
