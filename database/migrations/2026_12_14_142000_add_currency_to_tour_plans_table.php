<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A trip has one currency. It is added as a new column rather
        // than an edit to the original migration, because that migration
        // has already been applied and editing it changes the schema
        // only for a fresh install.
        Schema::table('tour_plans', function (Blueprint $table): void {
            $table->string('currency', 3)->default('BDT')->after('budget_max');
        });
    }

    public function down(): void
    {
        Schema::table('tour_plans', function (Blueprint $table): void {
            $table->dropColumn('currency');
        });
    }
};
