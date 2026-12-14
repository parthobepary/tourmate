<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_post_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('travel_post_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['travel_post_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_post_photos');
    }
};
