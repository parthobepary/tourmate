<?php

namespace Tests\Feature;

use App\Models\BusProvider;
use App\Models\BusService;
use App\Support\BusSearchQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BusServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A service on the given route.
     */
    private function service(
        string $from = 'Dhaka',
        string $to = 'Chattogram',
        string $time = '08:00',
        string $class = 'ac',
        ?BusProvider $provider = null,
    ): BusService {
        $provider ??= BusProvider::factory()->create();

        return BusService::factory()->create([
            'provider_id' => $provider->id,
            'from_terminal' => $from,
            'to_terminal' => $to,
            'departure_time' => $time,
            'class' => $class,
        ]);
    }

    public function test_the_catalogue_is_public(): void
    {
        $this->service();

        $this->get('/buses')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('BusServices/Index')
                ->has('services', 1)
            );
    }

    public function test_the_search_narrows_the_services(): void
    {
        $this->service('Dhaka', 'Chattogram', '08:00');
        $this->service('Dhaka', 'Sylhet', '09:00');
        $this->service('Chattogram', 'Dhaka', '10:00');

        $this->get('/buses?from=Dhaka&to=Chattogram')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('services', 1)
                ->where('services.0.from', 'Dhaka')
                ->where('services.0.to', 'Chattogram')
            );
    }

    public function test_the_search_can_filter_by_class(): void
    {
        $this->service('Dhaka', 'Chattogram', '08:00', 'ac');
        $this->service('Dhaka', 'Chattogram', '09:00', 'non_ac');

        $this->get('/buses?from=Dhaka&to=Chattogram&class=non_ac')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('services', 1)
                ->where('services.0.class', 'non_ac')
            );
    }

    public function test_an_unknown_class_is_ignored(): void
    {
        $this->service('Dhaka', 'Chattogram', '08:00', 'ac');
        $this->service('Dhaka', 'Chattogram', '09:00', 'non_ac');

        // A browser can send anything, so a class that does not exist is
        // dropped rather than searched for.
        $this->get('/buses?class=spaceship')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('services', 2)
                ->where('filters.class', null)
            );
    }

    public function test_the_services_come_with_a_booking_link(): void
    {
        $provider = BusProvider::factory()->create([
            'name' => 'Green Line',
            'booking_url_template' => 'https://example.com/book?from={from}&to={to}&date={date}',
        ]);

        $service = $this->service('Dhaka', 'Chattogram', '08:00', 'ac', $provider);

        $this->get('/buses')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('services.0.url', 'https://example.com/book?from=Dhaka&to=Chattogram&date='.now()->toDateString())
                ->where('services.0.phone', null)
                ->where('services.0.provider', 'Green Line')
            );
    }

    public function test_the_booking_url_escapes_the_terminals(): void
    {
        $provider = BusProvider::factory()->create([
            'booking_url_template' => 'https://example.com/book?from={from}&to={to}',
        ]);

        $url = $provider->bookingUrl([
            'from' => "Cox's Bazar",
            'to' => 'Dhaka',
        ]);

        $this->assertSame('https://example.com/book?from=Cox%27s%20Bazar&to=Dhaka', $url);
    }

    public function test_an_operator_can_use_its_own_placeholder_names(): void
    {
        // Green Line expects `from_city` and a `d-m-Y` departure date,
        // so the template names its own placeholders.
        $provider = BusProvider::factory()->create([
            'booking_url_template' => 'https://example.com/search-trips?from_city={from_city}&to_city={to_city}&departure_date={departure_date}',
        ]);

        $service = $this->service('Dhaka', 'Chattogram', '08:00', 'ac', $provider);

        $this->assertSame(
            'https://example.com/search-trips?from_city=Dhaka&to_city=Chattogram&departure_date='.now()->format('d-m-Y'),
            $service->bookingUrl(),
        );
    }

    public function test_an_operator_without_a_website_gives_the_phone_number(): void
    {
        // Not every operator sells tickets online. The counter takes
        // the booking, so the link is the phone number.
        $provider = BusProvider::factory()->create([
            'name' => 'Counter Only',
            'booking_url_template' => '',
            'phone' => '+880 2 1234567',
        ]);

        $service = $this->service('Dhaka', 'Chattogram', '08:00', 'ac', $provider);

        $link = $service->bookingLink();

        $this->assertNull($link['url']);
        $this->assertSame('+880 2 1234567', $link['phone']);

        $this->get('/buses')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('services.0.url', null)
                ->where('services.0.phone', '+880 2 1234567')
            );
    }

    public function test_the_search_page_offers_the_terminals(): void
    {
        $this->service('Dhaka', 'Chattogram');
        $this->service('Sylhet', 'Sreemangal');

        $this->get('/buses')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('terminals', 4)
            );
    }

    public function test_the_catalogue_can_be_seeded(): void
    {
        $this->seed(\Database\Seeders\BusProviderSeeder::class);
        $this->seed(\Database\Seeders\BusServiceSeeder::class);

        $this->assertGreaterThan(0, BusProvider::count());
        $this->assertGreaterThan(50, BusService::count());

        // Every service has an operator, a fare and a source.
        BusService::query()->with('provider')->get()->each(function (BusService $service): void {
            $this->assertNotNull($service->provider);
            $this->assertGreaterThan(0, $service->fare_min);
            $this->assertGreaterThanOrEqual($service->fare_min, $service->fare_max);
            $this->assertNotNull($service->source_url);
        });
    }

    public function test_seeding_twice_does_not_duplicate(): void
    {
        $this->seed(\Database\Seeders\BusProviderSeeder::class);
        $this->seed(\Database\Seeders\BusServiceSeeder::class);

        $services = BusService::count();
        $providers = BusProvider::count();

        $this->seed(\Database\Seeders\BusProviderSeeder::class);
        $this->seed(\Database\Seeders\BusServiceSeeder::class);

        $this->assertSame($services, BusService::count());
        $this->assertSame($providers, BusProvider::count());
    }

    public function test_every_seeded_operator_has_a_booking_route(): void
    {
        $this->seed(\Database\Seeders\BusProviderSeeder::class);

        // An operator either has a website to book on or a phone number
        // to call. One without either is a dead end for the traveller.
        BusProvider::query()->get()->each(function (BusProvider $provider): void {
            $link = $provider->bookingLink(['from' => 'Dhaka', 'to' => 'Chattogram', 'date' => now()->toDateString()]);

            if ($provider->hasBookingSite()) {
                $this->assertNotEmpty($link['url'], $provider->name.' has no booking URL.');
                $this->assertStringStartsWith('http', $link['url'], $provider->name.' is not a web address.');
                $this->assertStringNotContainsString('{', $link['url'], $provider->name.' has an unfilled placeholder.');

                return;
            }

            $this->assertNotEmpty($link['phone'], $provider->name.' has neither a website nor a phone number.');
        });
    }

    public function test_the_seeded_booking_urls_are_the_operators_real_pages(): void
    {
        $this->seed(\Database\Seeders\BusProviderSeeder::class);

        // The paths each operator's own site actually serves. A template
        // that points at a page the operator does not have is a 404 the
        // traveller has to discover for themselves.
        $expected = [
            'green-line' => 'https://greenlinebd.com/search-trips?',
            'shohoz' => 'https://shohoz.com/bus-tickets/booking/bus-reservation',
            'bd-tickets' => 'https://bdtickets.com/book?',
            'chokrojan' => 'https://chokrojan.com/booking?',
            'akash-travels' => 'https://www.akashbus.com/#/booking',
            'new-green-express' => 'https://www.newgreenexpressbd.xyz/booking?',
            'brtc' => 'http://103.204.80.113:8181/#/login',
            'sa-paribahan' => 'https://saparibahan.com/#/booking',
            'indus-river' => 'https://indusriver.com/booking?',
        ];

        foreach ($expected as $slug => $prefix) {
            $provider = BusProvider::query()->where('slug', $slug)->firstOrFail();

            $this->assertStringStartsWith(
                $prefix,
                $provider->bookingUrl(['from' => 'Dhaka', 'to' => 'Chattogram', 'date' => now()->toDateString()]),
                $provider->name.' points at the wrong page.',
            );
        }

        // The three operators without a website are booked at the counter.
        foreach (['nagorik', 'shyamoli-nr', 't-bengal'] as $slug) {
            $provider = BusProvider::query()->where('slug', $slug)->firstOrFail();

            $this->assertFalse($provider->hasBookingSite(), $provider->name.' should be booked at the counter.');
        }
    }

    public function test_the_search_query_reads_the_request(): void
    {
        $query = BusSearchQuery::fromRequest(
            \Illuminate\Http\Request::create('/buses?from=Dhaka&to=Chattogram&date=2026-12-20&class=ac')
        );

        $this->assertSame('Dhaka', $query->from);
        $this->assertSame('Chattogram', $query->to);
        $this->assertSame('2026-12-20', $query->date);
        $this->assertSame('ac', $query->class);
    }

    public function test_the_search_query_drops_an_unparseable_date(): void
    {
        $query = BusSearchQuery::fromRequest(
            \Illuminate\Http\Request::create('/buses?date=not-a-date')
        );

        $this->assertNull($query->date);
    }
}
