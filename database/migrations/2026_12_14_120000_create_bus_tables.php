<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // The operator's own booking page, with {from}, {to} and {date}
            // placeholders that the server fills in.
            $table->string('booking_url_template');
            $table->string('phone')->nullable();
            $table->string('logo_url')->nullable();
            $table->timestamps();
        });

        Schema::create('bus_services', function (Blueprint $table): void {
            $table->id();
            // The table is named explicitly: constrained() would otherwise
            // infer "providers" from the column name.
            $table->foreignId('provider_id')->constrained('bus_providers')->cascadeOnDelete();
            $table->string('from_terminal');
            $table->string('to_terminal');
            $table->time('departure_time');
            $table->unsignedInteger('duration_minutes');
            // ac | non_ac | sleeper
            $table->string('class')->default('non_ac');
            $table->unsignedInteger('fare_min');
            $table->unsignedInteger('fare_max');
            $table->string('source_url')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();

            $table->index(['from_terminal', 'to_terminal']);
            $table->index(['to_terminal', 'departure_time']);
        });

        Schema::create('bus_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bus_service_id')->constrained('bus_services')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('bus_providers')->cascadeOnDelete();
            // planned | booked | cancelled
            $table->string('status')->default('planned');
            $table->date('travel_date');
            $table->unsignedTinyInteger('seats')->default(1);
            // The traveller's own confirmation code, pasted in once they
            // have booked on the operator's site.
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // The panel lists a person's bookings by date.
            $table->index(['user_id', 'travel_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_bookings');
        Schema::dropIfExists('bus_services');
        Schema::dropIfExists('bus_providers');
    }
};
