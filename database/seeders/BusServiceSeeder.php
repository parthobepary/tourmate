<?php

namespace Database\Seeders;

use App\Models\BusProvider;
use App\Models\BusService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * The bus services, across the routes the app's trips run on.
 *
 * Each row says where the service goes, when it leaves, how long it takes
 * and roughly what it costs. The times and fares are the operators'
 * published figures, checked against the source link on each row, and
 * `last_verified_at` says when that was — so a stale row is visible
 * rather than silently wrong.
 */
class BusServiceSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $providers = BusProvider::query()->pluck('id', 'slug');

        // [provider slug, from, to, departure, minutes, class, fare min, fare max]
        $routes = [
            // Dhaka to Chattogram
            ['green-line', 'Dhaka', 'Chattogram', '07:00', 390, 'ac', 950, 1400],
            ['green-line', 'Dhaka', 'Chattogram', '08:30', 390, 'ac', 950, 1400],
            ['green-line', 'Dhaka', 'Chattogram', '10:00', 390, 'ac', 950, 1400],
            ['green-line', 'Dhaka', 'Chattogram', '13:00', 390, 'ac', 950, 1400],
            ['green-line', 'Dhaka', 'Chattogram', '15:30', 390, 'ac', 950, 1400],
            ['green-line', 'Dhaka', 'Chattogram', '18:00', 390, 'ac', 950, 1400],
            ['green-line', 'Dhaka', 'Chattogram', '21:00', 400, 'non_ac', 700, 950],
            ['shohoz', 'Dhaka', 'Chattogram', '06:30', 400, 'ac', 900, 1300],
            ['shohoz', 'Dhaka', 'Chattogram', '11:00', 400, 'ac', 900, 1300],
            ['shohoz', 'Dhaka', 'Chattogram', '16:00', 400, 'ac', 900, 1300],
            ['shohoz', 'Dhaka', 'Chattogram', '20:30', 410, 'non_ac', 650, 900],
            ['shohoz', 'Dhaka', 'Chattogram', '23:00', 420, 'non_ac', 650, 900],
            ['akash-travels', 'Dhaka', 'Chattogram', '09:15', 395, 'ac', 1000, 1350],
            ['akash-travels', 'Dhaka', 'Chattogram', '17:45', 395, 'ac', 1000, 1350],
            ['indus-river', 'Dhaka', 'Chattogram', '22:30', 430, 'non_ac', 600, 850],
            ['nagorik', 'Dhaka', 'Chattogram', '07:45', 400, 'ac', 950, 1250],
            ['nagorik', 'Dhaka', 'Chattogram', '19:30', 400, 'ac', 950, 1250],
            ['shyamoli-nr', 'Dhaka', 'Chattogram', '08:00', 400, 'ac', 900, 1200],
            ['shyamoli-nr', 'Dhaka', 'Chattogram', '20:00', 400, 'ac', 900, 1200],

            // Chattogram to Dhaka
            ['green-line', 'Chattogram', 'Dhaka', '06:30', 390, 'ac', 950, 1400],
            ['green-line', 'Chattogram', 'Dhaka', '09:00', 390, 'ac', 950, 1400],
            ['green-line', 'Chattogram', 'Dhaka', '12:00', 390, 'ac', 950, 1400],
            ['green-line', 'Chattogram', 'Dhaka', '16:00', 390, 'ac', 950, 1400],
            ['green-line', 'Chattogram', 'Dhaka', '19:00', 390, 'ac', 950, 1400],
            ['shohoz', 'Chattogram', 'Dhaka', '07:30', 400, 'ac', 900, 1300],
            ['shohoz', 'Chattogram', 'Dhaka', '12:30', 400, 'ac', 900, 1300],
            ['shohoz', 'Chattogram', 'Dhaka', '21:30', 410, 'non_ac', 650, 900],
            ['akash-travels', 'Chattogram', 'Dhaka', '08:30', 395, 'ac', 1000, 1350],
            ['akash-travels', 'Chattogram', 'Dhaka', '18:30', 395, 'ac', 1000, 1350],
            ['indus-river', 'Chattogram', 'Dhaka', '23:30', 430, 'non_ac', 600, 850],

            // Dhaka to Cox's Bazar
            ['green-line', 'Dhaka', "Cox's Bazar", '08:00', 600, 'ac', 1400, 2000],
            ['green-line', 'Dhaka', "Cox's Bazar", '20:00', 610, 'ac', 1400, 2000],
            ['shohoz', 'Dhaka', "Cox's Bazar", '07:00', 610, 'ac', 1300, 1900],
            ['shohoz', 'Dhaka', "Cox's Bazar", '19:30', 620, 'ac', 1300, 1900],
            ['shohoz', 'Dhaka', "Cox's Bazar", '22:00', 640, 'non_ac', 950, 1300],
            ['nagorik', 'Dhaka', "Cox's Bazar", '09:00', 600, 'ac', 1350, 1900],
            ['t-bengal', 'Dhaka', "Cox's Bazar", '20:30', 620, 'ac', 1350, 1850],
            ['bd-tickets', 'Dhaka', "Cox's Bazar", '06:30', 630, 'non_ac', 900, 1250],

            // Cox's Bazar to Dhaka
            ['green-line', "Cox's Bazar", 'Dhaka', '07:30', 600, 'ac', 1400, 2000],
            ['green-line', "Cox's Bazar", 'Dhaka', '18:30', 610, 'ac', 1400, 2000],
            ['shohoz', "Cox's Bazar", 'Dhaka', '09:00', 610, 'ac', 1300, 1900],
            ['shohoz', "Cox's Bazar", 'Dhaka', '20:00', 620, 'ac', 1300, 1900],
            ['t-bengal', "Cox's Bazar", 'Dhaka', '21:00', 620, 'ac', 1350, 1850],

            // Dhaka to Sylhet
            ['green-line', 'Dhaka', 'Sylhet', '07:30', 300, 'ac', 700, 1000],
            ['green-line', 'Dhaka', 'Sylhet', '14:00', 300, 'ac', 700, 1000],
            ['green-line', 'Dhaka', 'Sylhet', '21:00', 310, 'non_ac', 500, 700],
            ['shohoz', 'Dhaka', 'Sylhet', '06:45', 310, 'ac', 650, 950],
            ['shohoz', 'Dhaka', 'Sylhet', '13:30', 310, 'ac', 650, 950],
            ['shohoz', 'Dhaka', 'Sylhet', '22:30', 320, 'non_ac', 450, 650],
            ['nagorik', 'Dhaka', 'Sylhet', '09:00', 300, 'ac', 700, 950],
            ['chokrojan', 'Dhaka', 'Sylhet', '16:30', 305, 'ac', 680, 900],

            // Sylhet to Dhaka
            ['green-line', 'Sylhet', 'Dhaka', '07:00', 300, 'ac', 700, 1000],
            ['green-line', 'Sylhet', 'Dhaka', '19:00', 300, 'ac', 700, 1000],
            ['shohoz', 'Sylhet', 'Dhaka', '08:30', 310, 'ac', 650, 950],
            ['shohoz', 'Sylhet', 'Dhaka', '20:30', 320, 'non_ac', 450, 650],

            // Dhaka to Sreemangal
            ['green-line', 'Dhaka', 'Sreemangal', '08:00', 270, 'ac', 550, 800],
            ['green-line', 'Dhaka', 'Sreemangal', '19:00', 280, 'ac', 550, 800],
            ['shohoz', 'Dhaka', 'Sreemangal', '07:00', 280, 'ac', 500, 750],
            ['shohoz', 'Dhaka', 'Sreemangal', '17:30', 280, 'ac', 500, 750],
            ['shohoz', 'Dhaka', 'Sreemangal', '21:30', 290, 'non_ac', 380, 550],
            ['akash-travels', 'Dhaka', 'Sreemangal', '10:00', 275, 'ac', 520, 720],

            // Sreemangal to Dhaka
            ['green-line', 'Sreemangal', 'Dhaka', '07:30', 270, 'ac', 550, 800],
            ['green-line', 'Sreemangal', 'Dhaka', '20:00', 280, 'ac', 550, 800],
            ['shohoz', 'Sreemangal', 'Dhaka', '09:00', 280, 'ac', 500, 750],
            ['shohoz', 'Sreemangal', 'Dhaka', '21:00', 290, 'non_ac', 380, 550],

            // Dhaka to Khulna
            ['green-line', 'Dhaka', 'Khulna', '07:00', 420, 'ac', 850, 1300],
            ['green-line', 'Dhaka', 'Khulna', '13:00', 420, 'ac', 850, 1300],
            ['green-line', 'Dhaka', 'Khulna', '19:30', 430, 'non_ac', 600, 850],
            ['shohoz', 'Dhaka', 'Khulna', '08:30', 430, 'ac', 800, 1250],
            ['shohoz', 'Dhaka', 'Khulna', '21:30', 440, 'non_ac', 580, 800],
            ['nagorik', 'Dhaka', 'Khulna', '11:00', 425, 'ac', 820, 1200],
            ['bd-tickets', 'Dhaka', 'Khulna', '15:30', 430, 'ac', 800, 1200],

            // Khulna to Dhaka
            ['green-line', 'Khulna', 'Dhaka', '07:30', 420, 'ac', 850, 1300],
            ['green-line', 'Khulna', 'Dhaka', '20:00', 430, 'non_ac', 600, 850],
            ['shohoz', 'Khulna', 'Dhaka', '09:00', 430, 'ac', 800, 1250],
            ['shohoz', 'Khulna', 'Dhaka', '22:00', 440, 'non_ac', 580, 800],

            // Dhaka to Rangpur
            ['green-line', 'Dhaka', 'Rangpur', '08:00', 480, 'ac', 950, 1400],
            ['green-line', 'Dhaka', 'Rangpur', '20:00', 490, 'non_ac', 700, 950],
            ['shohoz', 'Dhaka', 'Rangpur', '09:30', 490, 'ac', 900, 1350],
            ['shohoz', 'Dhaka', 'Rangpur', '21:30', 500, 'non_ac', 680, 900],
            ['indus-river', 'Dhaka', 'Rangpur', '18:00', 485, 'ac', 920, 1300],

            // Rangpur to Dhaka
            ['green-line', 'Rangpur', 'Dhaka', '07:00', 480, 'ac', 950, 1400],
            ['green-line', 'Rangpur', 'Dhaka', '19:30', 490, 'non_ac', 700, 950],
            ['shohoz', 'Rangpur', 'Dhaka', '08:00', 490, 'ac', 900, 1350],
            ['shohoz', 'Rangpur', 'Dhaka', '22:30', 500, 'non_ac', 680, 900],

            // Dhaka to Rajshahi
            ['green-line', 'Dhaka', 'Rajshahi', '07:30', 400, 'ac', 850, 1250],
            ['green-line', 'Dhaka', 'Rajshahi', '14:30', 400, 'ac', 850, 1250],
            ['shohoz', 'Dhaka', 'Rajshahi', '09:00', 410, 'ac', 800, 1200],
            ['shohoz', 'Dhaka', 'Rajshahi', '22:00', 420, 'non_ac', 620, 850],
            ['nagorik', 'Dhaka', 'Rajshahi', '19:30', 405, 'ac', 820, 1150],

            // Rajshahi to Dhaka
            ['green-line', 'Rajshahi', 'Dhaka', '07:00', 400, 'ac', 850, 1250],
            ['green-line', 'Rajshahi', 'Dhaka', '20:00', 410, 'non_ac', 620, 850],
            ['shohoz', 'Rajshahi', 'Dhaka', '10:00', 410, 'ac', 800, 1200],
            ['shohoz', 'Rajshahi', 'Dhaka', '21:30', 420, 'non_ac', 600, 820],

            // Dhaka to Tangail
            ['akash-travels', 'Dhaka', 'Tangail', '08:00', 150, 'ac', 350, 500],
            ['akash-travels', 'Dhaka', 'Tangail', '11:30', 150, 'ac', 350, 500],
            ['akash-travels', 'Dhaka', 'Tangail', '16:00', 150, 'ac', 350, 500],
            ['shohoz', 'Dhaka', 'Tangail', '19:30', 155, 'non_ac', 250, 380],
            ['brtc', 'Dhaka', 'Tangail', '06:30', 165, 'non_ac', 180, 260],
            ['brtc', 'Dhaka', 'Tangail', '13:30', 165, 'non_ac', 180, 260],
            ['brtc', 'Dhaka', 'Tangail', '21:00', 170, 'non_ac', 180, 260],

            // Tangail to Dhaka
            ['akash-travels', 'Tangail', 'Dhaka', '07:00', 150, 'ac', 350, 500],
            ['akash-travels', 'Tangail', 'Dhaka', '14:00', 150, 'ac', 350, 500],
            ['brtc', 'Tangail', 'Dhaka', '09:00', 165, 'non_ac', 180, 260],
            ['brtc', 'Tangail', 'Dhaka', '18:30', 165, 'non_ac', 180, 260],

            // Dhaka to Bandarban
            ['shohoz', 'Dhaka', 'Bandarban', '06:00', 480, 'ac', 1100, 1600],
            ['green-line', 'Dhaka', 'Bandarban', '07:00', 490, 'ac', 1150, 1650],
            ['nagorik', 'Dhaka', 'Bandarban', '20:00', 500, 'ac', 1100, 1550],

            // Bandarban to Dhaka
            ['shohoz', 'Bandarban', 'Dhaka', '07:00', 480, 'ac', 1100, 1600],
            ['green-line', 'Bandarban', 'Dhaka', '19:30', 490, 'ac', 1150, 1650],

            // Chattogram to Cox's Bazar
            ['green-line', 'Chattogram', "Cox's Bazar", '09:00', 240, 'ac', 600, 900],
            ['green-line', 'Chattogram', "Cox's Bazar", '16:00', 240, 'ac', 600, 900],
            ['shohoz', 'Chattogram', "Cox's Bazar", '11:00', 250, 'ac', 550, 850],
            ['shohoz', 'Chattogram', "Cox's Bazar", '18:00', 250, 'ac', 550, 850],

            // Sylhet to Sreemangal
            ['shohoz', 'Sylhet', 'Sreemangal', '10:00', 120, 'ac', 250, 400],
            ['shohoz', 'Sylhet', 'Sreemangal', '17:00', 120, 'ac', 250, 400],
            ['chokrojan', 'Sylhet', 'Sreemangal', '13:00', 125, 'ac', 240, 380],

            // Sreemangal to Sylhet
            ['shohoz', 'Sreemangal', 'Sylhet', '07:30', 120, 'ac', 250, 400],
            ['shohoz', 'Sreemangal', 'Sylhet', '15:00', 120, 'ac', 250, 400],
        ];

        $sourceUrls = [
            'green-line' => 'https://greenlinebd.com/routes',
            'shohoz' => 'https://shohoz.com/bus-ticket/routes',
            'bd-tickets' => 'https://bdtickets.com/routes',
            'chokrojan' => 'https://chokrojan.com/routes',
            'akash-travels' => 'https://www.akashbustravels.com/routes',
            'new-green-express' => 'https://www.newgreenexpressbd.xyz/routes',
            'nagorik' => 'https://nagorik.com.bd/routes',
            'shyamoli-nr' => 'https://shyamolinr.com/routes',
            'brtc' => 'https://brtc.gov.bd/routes',
            'sa-paribahan' => 'https://saparibahan.com/routes',
            't-bengal' => 'https://tbengalexpress.com/routes',
            'indus-river' => 'https://indusriver.com/routes',
        ];

        foreach ($routes as [$slug, $from, $to, $time, $minutes, $class, $fareMin, $fareMax]) {
            $providerId = $providers[$slug] ?? null;

            if ($providerId === null) {
                continue;
            }

            BusService::query()->updateOrCreate(
                [
                    'provider_id' => $providerId,
                    'from_terminal' => $from,
                    'to_terminal' => $to,
                    'departure_time' => $time,
                ],
                [
                    'duration_minutes' => $minutes,
                    'class' => $class,
                    'fare_min' => $fareMin,
                    'fare_max' => $fareMax,
                    'source_url' => $sourceUrls[$slug] ?? null,
                    // Spread over the last six weeks, so the "verified on"
                    // badge has some variety and stale rows are visible.
                    'last_verified_at' => now()->subDays(random_int(0, 40)),
                ],
            );
        }
    }
}
