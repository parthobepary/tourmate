<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_expense_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trip_expense_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The share this person owes, in the expense's minor unit.
            //
            // The sum of the shares must equal the expense's amount
            // exactly — that is the invariant the whole balance rests on.
            // It is stored rather than derived so the split can later
            // become exact amounts or percentages without rewriting
            // history.
            $table->unsignedBigInteger('share');

            $table->timestamps();

            // One share per person per expense. The database enforces it,
            // so a double submit cannot create two rows.
            $table->unique(['trip_expense_id', 'user_id']);

            // A member's own expenses are always filtered by user_id.
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_expense_participants');
    }
};
