<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who a traveller has chosen to tell where they are.
     *
     * The list is **explicit**. Everybody on the trip does not
     * automatically get to see the location — the traveller names
     * the people, and only those names are on this table.
     *
     * A recipient is somebody on the trip. The server checks that
     * when the row is written, because a browser can send any id.
     */
    public function up(): void
    {
        Schema::create('location_share_recipients', function (Blueprint $table): void {
            $table->id();

            // The share this person was added to.
            $table->foreignId('location_share_id')->constrained()->cascadeOnDelete();

            // The person who may see the location.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->timestamps();

            // A person is added to a share once.
            $table->unique(['location_share_id', 'user_id']);

            // The shares one person has been added to.
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_share_recipients');
    }
};
