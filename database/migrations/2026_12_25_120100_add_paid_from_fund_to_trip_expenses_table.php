<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where an expense's money came from.
     *
     * Without this, a trip that keeps a common fund gets its balances
     * backwards: the person who holds the pot pays for everything, so
     * they look as though the whole group owes them — when in fact they
     * were spending money the group had already handed over.
     *
     * False is the honest default for every row that already exists:
     * before there was a fund, every expense came out of somebody's own
     * pocket.
     */
    public function up(): void
    {
        Schema::table('trip_expenses', function (Blueprint $table): void {
            $table->boolean('paid_from_fund')->default(false)->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('trip_expenses', function (Blueprint $table): void {
            $table->dropColumn('paid_from_fund');
        });
    }
};
