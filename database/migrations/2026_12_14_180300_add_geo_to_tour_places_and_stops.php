<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give the trip's places and stops a position.
     *
     * Before this, both carried a name the group wrote and nothing
     * else, so neither could be put on a map. The columns are nullable
     * because **the app will not invent a position**: a place the group
     * named and did not look up has no coordinates, and says so.
     *
     * The link to the canonical `places` table is what makes a trip's
     * place a *verified* place rather than a name — the coordinates
     * come from the provider's own answer, and the page says where it
     * came from and when it was checked.
     */
    public function up(): void
    {
        Schema::table('tour_places', function (Blueprint $table): void {
            // The canonical place this row points at, when the group
            // picked one from the search rather than typed a name.
            $table->foreignId('place_id')->nullable()->after('name')->constrained()->nullOnDelete();

            // The position, copied from the canonical place so the map
            // can be drawn without joining on every row.
            $table->decimal('latitude', 10, 7)->nullable()->after('place_id');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');

            // Whether the position was confirmed by a provider, and when.
            $table->dateTime('verified_at')->nullable()->after('longitude');

            $table->index('place_id');
        });

        Schema::table('itinerary_stops', function (Blueprint $table): void {
            // The canonical place this stop is at, when the group looked
            // it up.
            $table->foreignId('place_id')->nullable()->after('place')->constrained()->nullOnDelete();

            // The position of the stop.
            $table->decimal('latitude', 10, 7)->nullable()->after('place_id');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');

            $table->dateTime('verified_at')->nullable()->after('longitude');

            $table->index('place_id');
        });
    }

    public function down(): void
    {
        Schema::table('tour_places', function (Blueprint $table): void {
            $table->dropIndex(['place_id']);
            $table->dropConstrainedForeignId('place_id');
            $table->dropColumn(['latitude', 'longitude', 'verified_at']);
        });

        Schema::table('itinerary_stops', function (Blueprint $table): void {
            $table->dropIndex(['place_id']);
            $table->dropConstrainedForeignId('place_id');
            $table->dropColumn(['latitude', 'longitude', 'verified_at']);
        });
    }
};
