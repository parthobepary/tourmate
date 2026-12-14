<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accommodation_providers', function (Blueprint $table): void {
            $table->id();

            // The property's name, as the traveller would know it.
            $table->string('name');

            // A short handle, used in URLs and in the admin area.
            $table->string('slug')->unique();

            // The provider's own website. This is where the traveller is
            // sent to book — the app never takes the booking itself, so
            // the link must go to the source and nowhere else.
            $table->string('website')->nullable();

            // A phone number a traveller can ring. Shown only when the
            // provider gave one.
            $table->string('phone')->nullable();

            $table->string('logo_url')->nullable();

            // Where the property is. The coordinates are nullable: a
            // property we know of but cannot place is still a property,
            // it simply does not go on a map.
            $table->string('address')->nullable();
            $table->string('locality')->nullable();
            $table->string('destination')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // A provider who has been checked out by a moderator. An
            // unverified provider may still list a property, but the
            // page says their details are not checked.
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();

            // When the provider's own details were last looked at. The
            // page says how old they are rather than passing a stale
            // phone number off as current.
            $table->timestamp('last_verified_at')->nullable();

            // The provider's own account, when they manage their own
            // listing. A null owner means the listing was added by a
            // moderator on the provider's behalf.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            $table->index('destination');
            $table->index('locality');
            $table->index('is_verified');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodation_providers');
    }
};
