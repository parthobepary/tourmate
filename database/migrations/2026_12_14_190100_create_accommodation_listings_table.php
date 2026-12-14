<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accommodation_listings', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('accommodation_provider_id')
                ->constrained('accommodation_providers')
                ->cascadeOnDelete();

            // The property's name.
            $table->string('name');

            // A short handle, used in URLs.
            $table->string('slug')->unique();

            // What kind of place it is — a hotel, a resort, a homestay.
            $table->string('type')->default('hotel');

            // Where it is. The coordinates are nullable, and a place
            // without them is still listed: it simply does not appear
            // on a map.
            $table->string('address')->nullable();
            $table->string('locality')->nullable();
            $table->string('destination')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // What the traveller should know. This is the provider's own
            // writing, so it is never presented as something the app
            // checked.
            $table->text('description')->nullable();

            // The amenities, as a list of short labels — "wifi",
            // "breakfast", "pool", "airport shuttle".
            $table->json('amenities')->nullable();

            // The photos. A list of paths on the public disk.
            $table->json('photos')->nullable();

            // How many people can sleep there.
            $table->unsignedSmallInteger('capacity')->nullable();

            // The indicative price range, in the smallest unit of the
            // currency — 5000 means 50.00.
            //
            // These are only ever shown when the price has been
            // **verified**, and the row records that separately. A price
            // nobody checked is not shown at all, because a made-up
            // price is worse than no price.
            $table->unsignedInteger('price_min')->nullable();
            $table->unsignedInteger('price_max')->nullable();
            $table->string('currency', 3)->default('BDT');

            // Whether the price range was checked, and when. The page
            // says when it was last checked and how old it is.
            $table->boolean('price_verified')->default(false);
            $table->timestamp('price_verified_at')->nullable();

            // The provider's own booking page. This is where the
            // traveller books — the app does not take the booking and
            // does not pretend to. A null value means the property has
            // no booking link and is booked by phone.
            $table->string('booking_url')->nullable();

            // A sponsored listing is a paid placement. It is **labelled**
            // as one, everywhere it appears, and it is never presented
            // as an organic result.
            $table->boolean('is_sponsored')->default(false);

            // A listing a moderator has approved. An unapproved listing
            // is only visible to a moderator and to the provider who
            // owns it.
            $table->boolean('is_approved')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            // Whether the property is still taking travellers. This is
            // the provider's own claim, and it is **not** availability —
            // the app has no way of knowing which nights are free, so
            // it never shows a room.
            $table->boolean('is_active')->default(true);

            // The property's rating, when one has been collected. The
            // count is here too, because a rating with no count is
            // misleading.
            $table->decimal('rating', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->default(0);

            $table->timestamps();

            $table->index(['destination', 'type']);
            $table->index('locality');
            $table->index('is_approved');
            $table->index('is_sponsored');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodation_listings');
    }
};
