<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What the person wants to be told about, and how.
     *
     * This is a **JSON column** because it is always read whole and
     * never filtered by — it is a small set of switches on the person,
     * not a table with rows to query.
     *
     * Every switch defaults to **on**. A traveller who has never opened
     * the settings page must not silently be missing an application, a
     * message or an SOS. Turning something off has to be a deliberate
     * act.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('notification_preferences')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('notification_preferences');
        });
    }
};
