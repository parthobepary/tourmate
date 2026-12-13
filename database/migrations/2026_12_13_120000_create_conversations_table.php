<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('type')->default('group');
            $table->foreignId('tour_plan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('avatar')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();

            // A trip has exactly one group conversation.
            $table->unique('tour_plan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
