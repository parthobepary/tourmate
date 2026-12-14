<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guide_profiles', function (Blueprint $table): void {
            $table->id();

            // The guide's own account. A guide may be listed without an
            // account — a moderator can add one on somebody's behalf —
            // so this is nullable.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('name');
            $table->string('slug')->unique();

            // How the guide writes about themselves. This is the
            // guide's own words, and the page says so.
            $table->text('bio')->nullable();

            $table->string('photo_url')->nullable();

            // The languages the guide speaks. Stored as a list of slugs
            // from a fixed set, so the search can filter on them.
            $table->json('languages')->nullable();

            // The places the guide works in.
            $table->json('destinations')->nullable();

            // The things the guide is known for.
            $table->json('specialities')->nullable();

            // How long the guide has been doing this. The guide's own
            // claim — the app never certifies it.
            $table->unsignedInteger('years_experience')->nullable();

            // The guide's contact details. These are **not** sent to a
            // traveller until a booking request is accepted, so the page
            // cannot be scraped for phone numbers.
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('whatsapp')->nullable();

            // What the guide charges, in the currency's minor units.
            // Shown only once a moderator has checked it, the same way
            // a listing's price is.
            $table->unsignedInteger('rate_min')->nullable();
            $table->unsignedInteger('rate_max')->nullable();
            $table->string('currency')->default('BDT');
            $table->boolean('rate_verified')->default(false);
            $table->timestamp('rate_verified_at')->nullable();

            // A guide listing is only visible once a moderator has
            // approved it, exactly like an accommodation listing.
            $table->boolean('is_approved')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->boolean('is_active')->default(true);

            // The average of the reviews. It is only ever the average of
            // reviews that passed the eligibility check.
            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);

            $table->timestamps();

            $table->index(['is_approved', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_profiles');
    }
};
