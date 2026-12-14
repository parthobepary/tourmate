<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The places the app knows about.
     *
     * A place is either something a **provider** told us about — a
     * name, a position and a source we can point at — or something a
     * **traveller** wrote. The difference matters and it is kept in a
     * column, because the app must never present a name somebody typed
     * as a confirmed location.
     *
     * A user-written place has no coordinates unless the traveller
     * supplied them, and no source. The columns are nullable for
     * exactly that reason: there is no such thing as a "zero
     * latitude" place.
     */
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table): void {
            $table->id();

            // The name the place goes by.
            $table->string('name');

            // Where it is. Nullable, because a place somebody wrote may
            // have no position at all — the app will not invent one.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Where it is, in words.
            $table->string('address')->nullable();

            // The wider place it belongs to — a town, a district, a
            // region. Used to group search results and to name the
            // destination on a weather card.
            $table->string('locality')->nullable();

            // What kind of thing it is. A free string, because the
            // provider's own vocabulary is not ours to fix.
            $table->string('category')->nullable();

            // ---- What this place is, and where it came from ----
            //
            // 'provider' — a provider gave us this and we can point at
            // where it said so.
            // 'user'     — somebody typed it. It has no coordinates and
            //               no source unless they added them.
            $table->string('kind')->default('user');

            // The provider's name, and the page it said this on.
            $table->string('provider')->nullable();
            $table->string('source_url')->nullable();

            // When the provider's answer was fetched, and when it was
            // last confirmed. A place whose answer is old says so.
            $table->dateTime('verified_at')->nullable();

            // The provider's own identifier for the place, so the same
            // place found twice is one row rather than two.
            $table->string('provider_place_id')->nullable();

            $table->timestamps();

            // A search is by name.
            $table->index('name');

            // The provider's place, looked up by its own id.
            $table->index(['provider', 'provider_place_id']);

            // A place somebody wrote, listed by whoever wrote it.
            $table->index(['kind', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
    }
};
