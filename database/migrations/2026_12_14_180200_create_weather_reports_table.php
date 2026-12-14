<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The weather we have already looked up.
     *
     * A forecast is looked up once and kept for a while, because every
     * lookup costs money and because the answer does not change by the
     * minute. The row carries when it was fetched, so the page can say
     * how old it is rather than passing it off as live.
     *
     * A row is **only** ever written from a provider's own answer. There
     * is no such thing as a generated forecast: if the provider did not
     * say it, the app does not say it either.
     */
    public function up(): void
    {
        Schema::create('weather_reports', function (Blueprint $table): void {
            $table->id();

            // The place the forecast is for. Not a foreign key: the
            // destination is a name the group wrote, and a forecast is
            // looked up for that name rather than for a canonical place.
            $table->string('destination');

            // The day the forecast covers. A forecast is for a day, so
            // this is part of the identity of the row.
            $table->date('for_date');

            // The forecast, as the provider gave it. The columns are
            // nullable because a provider may give a high and a low and
            // no rain, or rain and no high.
            $table->decimal('high_c', 5, 1)->nullable();
            $table->decimal('low_c', 5, 1)->nullable();
            $table->decimal('rain_chance', 5, 1)->nullable();

            // The condition in words — "light rain", "clear".
            $table->string('condition')->nullable();

            // The provider's own summary, kept in its words rather than
            // rewritten, so the traveller can read what was actually
            // said.
            $table->text('summary')->nullable();

            // Where the answer came from, and when it was fetched.
            $table->string('provider')->nullable();
            $table->string('source_url')->nullable();
            $table->dateTime('fetched_at')->nullable();

            // When the row stops being worth showing. A forecast past
            // this is stale and the app says so rather than showing it
            // as current.
            $table->dateTime('expires_at')->nullable();

            $table->timestamps();

            // One forecast per place per day. A second lookup for the
            // same day updates the row rather than adding another.
            $table->unique(['destination', 'for_date']);

            // The cache is read by destination and day.
            $table->index(['destination', 'for_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_reports');
    }
};
