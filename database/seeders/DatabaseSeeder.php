<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Two accounts so there is always someone to test against: one plans
        // trips, the other applies to join them. Password for both: "password".
        User::factory()->create([
            'name' => 'Rafi Ahmed',
            'email' => 'rafi@tourmate.test',
            'city' => 'Dhaka',
            'gender' => 'male',
            'bio' => 'Weekend traveller, mostly hill tracks. Happy to sort out bus bookings.',
        ]);

        User::factory()->create([
            'name' => 'Nabila Rahman',
            'email' => 'nabila@tourmate.test',
            'city' => 'Chattogram',
            'gender' => 'female',
            'bio' => 'Photographer. Looking for groups heading to Saint Martin\'s and Sreemangal.',
        ]);
    }
}
