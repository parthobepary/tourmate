<?php

namespace Database\Seeders;

use App\Actions\StartConversation;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(StartConversation $startConversation): void
    {
        // The bus operators and their services. These come first so the
        // trips below can point at them.
        $this->call([
            BusProviderSeeder::class,
            BusServiceSeeder::class,
        ]);

        // Two accounts so there is always someone to test against: one plans
        // trips, the other applies to join them. Password for both: "password".
        // updateOrCreate so re-seeding does not trip over the unique email.
        $rafi = User::query()->updateOrCreate(
            ['email' => 'rafi@tourmate.test'],
            [
                'email' => 'rafi@tourmate.test',
                'name' => 'Rafi Ahmed',
                'password' => 'password',
                'city' => 'Dhaka',
                'gender' => 'male',
                'bio' => 'Weekend traveller, mostly hill tracks. Happy to sort out bus bookings.',
            ],
        );

        $nabila = User::query()->updateOrCreate(
            ['email' => 'nabila@tourmate.test'],
            [
                'email' => 'nabila@tourmate.test',
                'name' => 'Nabila Rahman',
                'password' => 'password',
                'city' => 'Chattogram',
                'gender' => 'female',
                'bio' => 'Photographer. Looking for groups heading to Saint Martin\'s and Sreemangal.',
            ],
        );

        // A handful of open trips so the browse page has something in it.
        $trips = [
            [
                'user_id' => $rafi->id,
                'title' => 'Sajek Hill Trek',
                'destination' => 'Sajek, Bandarban',
                'departure_from' => 'Dhaka',
                'description' => "Three days of hill trails, tea gardens and the famous Golden Buddha at the summit.\n\nWe leave Dhaka on Friday evening and stay in Rajdu at the top for two nights. Beds booked in advance, so the group needs to be final by the 12th.\n\nBring walking shoes, a light jacket — it gets cold up there at night — and cash for the tea stalls.",
                'budget_min' => 4500,
                'budget_max' => 7000,
                'max_members' => 6,
                'days' => 10,
            ],
            [
                'user_id' => $nabila->id,
                'title' => 'Saint Martin Island Photography Trip',
                'destination' => 'Saint Martin\'s Island, Cox\'s Bazar',
                'departure_from' => 'Chattogram',
                'description' => "Three nights on the island to photograph the early boats and the rock formations at Cherial.\n\nFerry from Cox's Bazar to Saint Martin's, then straight to the resort. Waterproof camera gear is essential — the wind picks up fast.",
                'budget_min' => 6000,
                'budget_max' => 9000,
                'max_members' => 5,
                'days' => 25,
            ],
            [
                'user_id' => $rafi->id,
                'title' => 'Sreemangal Weekend',
                'destination' => 'Sreemangal, Moulvibazar',
                'departure_from' => 'Dhaka',
                'description' => "A relaxed two-day weekend — Madhabkunda, the tea gardens and the illegal India border crossing for the curious.\n\nBus from Dhaka to Sreemangal in the morning, back Sunday evening. I'll book the bus once we have four people.",
                'budget_min' => 2500,
                'budget_max' => 4000,
                'max_members' => 8,
                'days' => 18,
            ],
            [
                'user_id' => $nabila->id,
                'title' => 'Cox\'s Bazar Beach Run',
                'destination' => 'Cox\'s Bazar',
                'departure_from' => 'Dhaka',
                'description' => "Long weekend down the coast — Laboni beach, the lighthouse at Inani, and a boat ride out to the coral reef at Himchari.\n\nTransport from Dhaka by bus to Cox's Bazar, then a local bus south to Inani.",
                'budget_min' => 5000,
                'budget_max' => 8000,
                'max_members' => 10,
                'days' => 32,
            ],
            [
                'user_id' => $rafi->id,
                'title' => 'Sundarbans Tiger Tracking',
                'destination' => 'Sundarbans, Khulna',
                'departure_from' => 'Dhaka',
                'description' => "Two days inside the mangrove forest — boat through the channels, tracking tigers on foot with the wardens.\n\nPermits take a few days to arrange, so apply now. Shared boat costs work out cheaper the more people we have.",
                'budget_min' => 7000,
                'budget_max' => 10000,
                'max_members' => 4,
                'days' => 40,
            ],
            [
                'user_id' => $nabila->id,
                'title' => 'Bandarban Khagrachhari Loop',
                'destination' => 'Bandarban',
                'departure_from' => 'Chattogram',
                'description' => "Five days through the hills — Alikadam, the Golden Buddha at Bogaibazar and the view down the Chimi valley.\n\nJeep from Chittagong to Bandarban, then local transport up the hill. Sleep in the tribal quarters at Khagrachhari.",
                'budget_min' => 6500,
                'budget_max' => 9500,
                'max_members' => 6,
                'days' => 47,
            ],
            [
                'user_id' => $rafi->id,
                'title' => 'Nilachal Tea Garden Weekend',
                'destination' => 'Nilachal, Sylhet',
                'departure_from' => 'Dhaka',
                'description' => "Two days in the tea gardens of Sylhet — the manicured rows at Nilachal and the more rugged ones at Jaflong, plus a boat on the Surma river.\n\nEarly start from Dhaka on Saturday, back Sunday night. Accommodation is a cottage share at Bichan Bandar.",
                'budget_min' => 3000,
                'budget_max' => 4500,
                'max_members' => 8,
                'days' => 15,
            ],
            [
                'user_id' => $nabila->id,
                'title' => 'Bogaibazar Waterfall Day Trip',
                'destination' => 'Bogaibazar, Bandarban',
                'departure_from' => 'Dhaka',
                'description' => "A day trip up to the waterfall above Bogaibazar, with the Golden Buddha temple on the way back down.\n\nLeave Dhaka at 5am to beat the traffic, back by evening. Jeep fare is shared between whoever comes.",
                'budget_min' => 2000,
                'budget_max' => 3000,
                'max_members' => 10,
                'days' => 7,
            ],
            [
                'user_id' => $rafi->id,
                'title' => 'Sitakunda Unwind',
                'destination' => 'Sitakunda, Chattogram',
                'departure_from' => 'Chattogram',
                'description' => "A quiet weekend by the hills above Chattogram — the Chandra Mahal waterfall trail and the beach at Sitakunda.\n\nVery little planning needed. Come for the day, stay for the night if you want to.",
                'budget_min' => 1500,
                'budget_max' => 2500,
                'max_members' => 12,
                'days' => 5,
            ],
            [
                'user_id' => $nabila->id,
                'title' => 'Rangpur Bamboo Rafting',
                'destination' => 'Rangpur',
                'departure_from' => 'Dhaka',
                'description' => "Two days around the Titas river — bamboo rafting at Kaptai lake, the atarshi and the Tushar Ghat.\n\nCanoeing on the river in the afternoon, camping by the bank overnight. The bus back runs late on Sunday.",
                'budget_min' => 4000,
                'budget_max' => 5500,
                'max_members' => 7,
                'days' => 55,
            ],
            [
                'user_id' => $rafi->id,
                'title' => 'Old Dhaka Heritage Walk',
                'destination' => 'Old Dhaka',
                'departure_from' => 'Dhaka',
                'description' => "A Sunday morning walking tour of the old city — Ahsan Manzil, the Rose Garden Palace and the old Burhanpur lanes.\n\nFood crawl included: pani puri at the Baitul Mukarram side stalls and a proper mishti at Ilisha.",
                'budget_min' => 500,
                'budget_max' => 1200,
                'max_members' => 15,
                'days' => 3,
            ],
            [
                'user_id' => $nabila->id,
                'title' => 'Chittagong Hill Tracts Jeep Safari',
                'destination' => 'Khagrachhari, Rangamati',
                'departure_from' => 'Chattogram',
                'description' => "Four days through the hills by jeep — the Alikadam lake, the Buddha Dhatu Jadi at Bogaibazar and the Ruma valley.\n\nThe road is rough in places but the jeep handles it. Guesthouse accommodation arranged along the way.",
                'budget_min' => 8000,
                'budget_max' => 11000,
                'max_members' => 6,
                'days' => 62,
            ],
            [
                'user_id' => $rafi->id,
                'title' => 'Moulvibazar Tea Country Slow Weekend',
                'destination' => 'Moulvibazar',
                'departure_from' => 'Dhaka',
                'description' => "Two slow days in the tea country — Amjhor tea estate, the wildlife centre at Habraganj and the old bazaar in Moulvibazar.\n\nNot much walking. Good food, cold weather and absolutely no schedule.",
                'budget_min' => 2800,
                'budget_max' => 4200,
                'max_members' => 9,
                'days' => 21,
            ],
            [
                'user_id' => $nabila->id,
                'title' => 'Gulf of Thailand Diving Weekend',
                'destination' => 'Satun, Thailand',
                'departure_from' => 'Chattogram',
                'description' => "Four days across the border for some of the cheapest diving in Asia — the karst islands around Koh Sichang.\n\nNeed a passport and two days for the border run. Prices are in Thai baht, converted roughly.",
                'budget_min' => 22000,
                'budget_max' => 30000,
                'max_members' => 6,
                'days' => 70,
            ],
            [
                'user_id' => $rafi->id,
                'title' => 'Tajhat Fort Photography Walk',
                'destination' => 'Dinajpur',
                'departure_from' => 'Dhaka',
                'description' => "A day trip north to the old Mughal fort, then on to the small hill at Borobari for sunset.\n\nEarly bus from Dhaka, plenty of time to shoot the fort in the morning light.",
                'budget_min' => 1800,
                'budget_max' => 2800,
                'max_members' => 8,
                'days' => 28,
            ],
        ];

        foreach ($trips as $trip) {
            $days = $trip['days'];
            unset($trip['days']);

            // Matched on the slug so re-seeding updates the same trips
            // rather than piling up duplicates with -2, -3 suffixes. The
            // slug is derived from the title rather than generated, so a
            // second seed run finds the same rows.
            $slug = Str::slug($trip['title']);

            $tour = TourPlan::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    ...$trip,
                    'start_date' => now()->addDays($days)->toDateString(),
                    'end_date' => now()->addDays($days + 3)->toDateString(),
                    'status' => TourPlan::STATUS_OPEN,
                ],
            );

            // Every trip gets its group chat, with the planner in it.
            $startConversation->forTrip($tour);
        }

        // The people-and-conversation layer: applicants, a group chat with
        // real messages, the boards of a couple of trips and a few bus
        // bookings. It runs last because it needs the trips above.
        $this->call(DemoContentSeeder::class);
    }
}
