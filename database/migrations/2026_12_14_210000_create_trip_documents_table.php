<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_documents', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // The person who put the document in the vault.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What the document is called. This is the label shown in the
            // list — it is the traveller's own words.
            $table->string('title');

            // A short label for grouping, e.g. "Tickets" or "Bookings".
            $table->string('label')->nullable();

            // Which kind of thing it is.
            $table->string('category')->default('other');

            // The file lives on the **private** disk. It has no public
            // URL and is only ever served through a route that checks
            // who is asking.
            $table->string('path');

            // The name the file had when it was uploaded. It is only a
            // label — it never becomes part of a path.
            $table->string('original_name');

            $table->unsignedBigInteger('size')->default(0);

            $table->string('mime_type')->nullable();

            // **Sensitive** documents are the ones the app will not put
            // offline by default: passports, identity documents, visas,
            // anything that proves who somebody is.
            //
            // The flag is set by the category when the document is
            // created, and it is the single gate the offline layer
            // checks. A sensitive document is never written to the
            // offline cache unless the traveller asks for it by name.
            $table->boolean('is_sensitive')->default(false);

            // Whether the trip has asked for this document to be
            // available offline. Only meaningful when the document is
            // **not** sensitive.
            $table->boolean('is_offline_enabled')->default(false);

            $table->timestamps();

            $table->index(['tour_plan_id', 'category']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_documents');
    }
};
