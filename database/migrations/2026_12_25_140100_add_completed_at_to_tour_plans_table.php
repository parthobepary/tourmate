<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the trip was marked finished.
     *
     * `status` already had a `done` value, but nothing ever set it and
     * nothing recorded *when*. The date matters: the completion figure
     * on a profile counts only trips that were actually closed off, so
     * a planner who never finishes the paperwork does not quietly drag
     * down the number of everybody who travelled with them.
     */
    public function up(): void
    {
        Schema::table('tour_plans', function (Blueprint $table): void {
            $table->timestamp('completed_at')->nullable()->after('status');

            // The profile asks "which of this person's trips are
            // finished", so the column is read as a filter.
            $table->index('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('tour_plans', function (Blueprint $table): void {
            $table->dropIndex(['completed_at']);
            $table->dropColumn('completed_at');
        });
    }
};
