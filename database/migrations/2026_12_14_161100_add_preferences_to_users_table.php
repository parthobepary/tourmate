<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The preferences that make two people compatible on paper.
     *
     * A traveller who can say "I like slow trips, small groups and a
     * budget around 5,000" can be found by somebody planning the same
     * thing. Without them, "find a travel partner" is a search box over
     * names.
     *
     * Nothing here is a protected trait. Travel style, pace and budget
     * are choices a person makes about how they want to travel, and the
     * matching is on those and on nothing else.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // How the person likes to travel: a backpacker, a comfort
            // traveller, an adventurer, and so on.
            $table->string('travel_style')->nullable()->after('city');

            // How fast the group moves.
            $table->string('pace')->nullable()->after('travel_style');

            // The budget range the person is comfortable with, in the
            // minor units of the currency — the same convention the
            // trips use.
            $table->unsignedInteger('budget_min')->nullable()->after('pace');
            $table->unsignedInteger('budget_max')->nullable()->after('budget_min');

            // Whether the person may be found by other travellers at
            // all. A person who turns this off is left out of the
            // directory and out of anybody's search results.
            $table->boolean('discoverable')->default(true)->after('budget_max');

            $table->index('travel_style');
            $table->index('pace');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('travel_style');
            $table->dropIndex('pace');
            $table->dropColumn(['travel_style', 'pace', 'budget_min', 'budget_max', 'discoverable']);
        });
    }
};
