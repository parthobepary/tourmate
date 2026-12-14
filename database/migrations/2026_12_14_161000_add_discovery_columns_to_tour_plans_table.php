<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The two things that make a trip findable.
     *
     * `visibility` says who may read the trip at all. `trip_type` says
     * what kind of trip it is, so somebody looking for a beach holiday
     * does not have to read every hill trek to find one.
     */
    public function up(): void
    {
        Schema::table('tour_plans', function (Blueprint $table): void {
            // Public is the default: a trip posted in the open is a trip
            // anybody may find. `listed` is a trip the planner keeps for
            // their own circle — it has a link, but it is not in the
            // browse list and it is not on anybody's profile.
            $table->string('visibility')->default('public')->after('status');

            // The kind of trip: a beach run, a hill trek, and so on.
            $table->string('trip_type')->nullable()->after('visibility');

            $table->index(['visibility', 'start_date']);
            $table->index('trip_type');
        });
    }

    public function down(): void
    {
        Schema::table('tour_plans', function (Blueprint $table): void {
            $table->dropIndex(['visibility', 'start_date']);
            $table->dropIndex('trip_type');
            $table->dropColumn(['visibility', 'trip_type']);
        });
    }
};
