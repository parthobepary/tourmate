<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A trip can be reported too.
     *
     * A trip is the one thing on the site that a stranger can put in
     * front of everybody else at once, so it has to be reportable for
     * the same reasons a post is.
     */
    public function up(): void
    {
        Schema::table('post_reports', function (Blueprint $table): void {
            $table->foreignId('tour_plan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->index('tour_plan_id');
        });
    }

    public function down(): void
    {
        Schema::table('post_reports', function (Blueprint $table): void {
            $table->dropIndex('tour_plan_id');
            $table->dropColumn('tour_plan_id');
        });
    }
};
