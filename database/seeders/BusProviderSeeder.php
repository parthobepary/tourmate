<?php

namespace Database\Seeders;

use App\Models\BusProvider;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * The bus operators, and where to book with each of them.
 *
 * The booking URL is a template. The URL is built on the server from
 * this table, and the browser only renders it — the template is never
 * sent to the client to be filled in there.
 *
 * Each operator's site expects its own query keys, so the template names
 * its own placeholders and the server fills whichever ones it finds:
 * Green Line wants `from_city`, `to_city` and `departure_date` in
 * `d-m-Y`, while most of the others want `from`, `to` and `date` in
 * `Y-m-d`. The placeholder names are the operator's, not ours.
 *
 * Not every operator sells tickets online. The ones that do not are
 * booked at the counter, so their template is empty and the app links to
 * their phone number instead of to a page that does not exist.
 */
class BusProviderSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $providers = [
            [
                'name' => 'Green Line Paribahan',
                'slug' => 'green-line',
                'booking_url_template' => 'https://greenlinebd.com/search-trips?from_city={from_city}&to_city={to_city}&departure_date={departure_date}&transport_type=1&submit=bus',
                'phone' => '+880 2 9612600',
            ],
            [
                'name' => 'Shohoz',
                'slug' => 'shohoz',
                'booking_url_template' => 'https://shohoz.com/bus-tickets/booking/bus-reservation',
                'phone' => '+880 2 48952222',
            ],
            [
                'name' => 'BD Tickets',
                'slug' => 'bd-tickets',
                'booking_url_template' => 'https://bdtickets.com/book?from={from}&to={to}&date={date}',
                'phone' => '+880 2 9334444',
            ],
            [
                'name' => 'Chokrojan',
                'slug' => 'chokrojan',
                'booking_url_template' => 'https://chokrojan.com/booking?from={from}&to={to}&date={date}',
                'phone' => '+880 2 55118888',
            ],
            [
                'name' => 'Akash Travels',
                'slug' => 'akash-travels',
                'booking_url_template' => 'https://www.akashbus.com/#/booking',
                'phone' => '+880 2 7191295',
            ],
            [
                'name' => 'New Green Express',
                'slug' => 'new-green-express',
                'booking_url_template' => 'https://www.newgreenexpressbd.xyz/booking?from={from}&to={to}&date={date}',
                'phone' => '+880 2 5501010',
            ],
            [
                'name' => 'Nagorik Travels',
                'slug' => 'nagorik',
                // No website to book on — the counter takes the booking.
                'booking_url_template' => '',
                'phone' => '+880 2 9330900',
            ],
            [
                'name' => 'Shyamoli NR',
                'slug' => 'shyamoli-nr',
                // Their site is http-only and has no booking page, so the
                // counter is the honest link.
                'booking_url_template' => '',
                'phone' => '+880 2 5502020',
            ],
            [
                'name' => 'BRTC',
                'slug' => 'brtc',
                // The e-ticket portal that brtc.gov.bd links to.
                'booking_url_template' => 'http://103.204.80.113:8181/#/login',
                'phone' => '+880 2 5514477',
            ],
            [
                'name' => 'SA Paribahan',
                'slug' => 'sa-paribahan',
                'booking_url_template' => 'https://saparibahan.com/#/booking',
                'phone' => '+880 2 7127453',
            ],
            [
                'name' => 'T Bengal Express',
                'slug' => 't-bengal',
                // No website to book on — the counter takes the booking.
                'booking_url_template' => '',
                'phone' => '+880 2 9334444',
            ],
            [
                'name' => 'Indus River',
                'slug' => 'indus-river',
                'booking_url_template' => 'https://indusriver.com/booking?from={from}&to={to}&date={date}',
                'phone' => '+880 2 9334444',
            ],
        ];

        foreach ($providers as $provider) {
            BusProvider::query()->updateOrCreate(
                ['slug' => $provider['slug']],
                $provider,
            );
        }
    }
}
