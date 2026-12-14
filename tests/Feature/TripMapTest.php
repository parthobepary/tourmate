<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\TourPlace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The trip on a map.
 *
 * The rule this file exists to pin down: **a place without a position
 * is not on the map, and the page says how many were left off.** A pin
 * in the wrong place is worse than no pin.
 */
class TripMapTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The answer the model gives when everything goes well.
     *
     * @param  list<array<string, mixed>>  $places
     * @return array<string, mixed>
     */
    private function answer(array $places): array
    {
        return [
            'content' => [[
                'type' => 'text',
                'text' => json_encode(['places' => $places]),
            ]],
        ];
    }

    /**
     * One place, as a provider would answer for it.
     *
     * @return array<string, mixed>
     */
    private function providerPlace(string $name = 'Sajek Valley'): array
    {
        return [
            'name' => $name,
            'latitude' => 23.9,
            'longitude' => 92.3,
            'address' => 'Sajek, Moulvibazar',
            'locality' => 'Sreemangal',
            'category' => 'viewpoint',
            'source_url' => 'https://example.com/sajek',
        ];
    }

    /**
     * A trip with one place that has a position and one that has not.
     */
    private function tripWithPlaces(User $owner): TourPlan
    {
        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'destination' => 'Sreemangal',
        ]);

        TourPlace::query()->create([
            'tour_plan_id' => $tour->id,
            'name' => 'Sajek Valley',
            'position' => 1,
            'latitude' => 23.9,
            'longitude' => 92.3,
            'verified_at' => now(),
        ]);

        TourPlace::query()->create([
            'tour_plan_id' => $tour->id,
            'name' => 'The tea stall near the bus stand',
            'position' => 2,
        ]);

        return $tour;
    }

    public function test_the_trip_page_has_a_map(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tripWithPlaces($owner);

        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->get('/tours/'.$tour->slug.'/map')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('TourPlans/Map')
                ->has('markers', 1)
                ->where('markers.0.title', 'Sajek Valley')
                ->where('markers.0.latitude', 23.9)
                ->where('markers.0.is_verified', true)
            );
    }

    public function test_a_place_without_a_position_is_not_on_the_map(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tripWithPlaces($owner);

        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->get('/tours/'.$tour->slug.'/map')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('markers', 1)
                // The place the group typed is left off, and the page
                // says how many were.
                ->where('unplaced_count', 1)
                ->where('total_count', 2)
            );
    }

    public function test_the_map_is_centred_on_the_places(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tripWithPlaces($owner);

        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->get('/tours/'.$tour->slug.'/map')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('center.lat', 23.9)
                ->where('center.lng', 92.3)
                ->where('bounds.south', 23.9)
                ->where('bounds.north', 23.9)
            );
    }

    public function test_a_trip_with_no_mapped_places_has_no_centre(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->get('/tours/'.$tour->slug.'/map')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('markers', 0)
                ->where('center', null)
                ->where('bounds', null)
            );
    }

    public function test_the_planner_can_ask_where_the_places_are(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'destination' => 'Sreemangal',
        ]);

        TourPlace::query()->create([
            'tour_plan_id' => $tour->id,
            'name' => 'Sajek Valley',
            'position' => 1,
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([
                $this->providerPlace('Sajek Valley'),
            ])),
        ]);

        $this->actingAs($owner)
            ->post('/tours/'.$tour->slug.'/map/enrich')
            ->assertRedirect();

        $place = TourPlace::query()->where('name', 'Sajek Valley')->firstOrFail();

        $this->assertSame(23.9, (float) $place->latitude);
        $this->assertSame(92.3, (float) $place->longitude);
        $this->assertNotNull($place->verified_at);
    }

    public function test_a_place_the_provider_cannot_find_keeps_no_position(): void
    {
        $owner = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'destination' => 'Sreemangal',
        ]);

        TourPlace::query()->create([
            'tour_plan_id' => $tour->id,
            'name' => 'A place that does not exist',
            'position' => 1,
        ]);

        // The provider answers with nothing at all.
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([])),
        ]);

        $this->actingAs($owner)
            ->post('/tours/'.$tour->slug.'/map/enrich')
            ->assertRedirect()
            ->assertSessionHas('error');

        $place = TourPlace::query()->where('name', 'A place that does not exist')->firstOrFail();

        // It is still on the trip. It simply has no pin.
        $this->assertNull($place->latitude);
        $this->assertNull($place->longitude);
    }

    public function test_somebody_elses_trip_has_no_map(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'visibility' => TourPlan::VISIBILITY_LISTED,
        ]);

        Http::preventStrayRequests();

        $this->actingAs($other)
            ->get('/tours/'.$tour->slug.'/map')
            ->assertNotFound();
    }

    public function test_a_stranger_cannot_fill_in_the_places(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'visibility' => TourPlan::VISIBILITY_LISTED,
        ]);

        Http::preventStrayRequests();

        // A write is refused outright — a stranger may not fill in the
        // group's places.
        $this->actingAs($other)
            ->post('/tours/'.$tour->slug.'/map/enrich')
            ->assertForbidden();
    }

    public function test_nearby_services_need_a_source(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tripWithPlaces($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'services' => [
                            // No source — this one is dropped.
                            [
                                'name' => 'Sreemangal General Hospital',
                                'kind' => 'hospital',
                                'latitude' => 24.0,
                                'longitude' => 92.4,
                                'address' => 'Station Road',
                                'phone' => null,
                                'source_url' => null,
                            ],
                            // Sourced — this one is kept.
                            [
                                'name' => 'Sreemangal Police Station',
                                'kind' => 'police_station',
                                'latitude' => 24.1,
                                'longitude' => 92.5,
                                'address' => 'Court Road',
                                'phone' => null,
                                'source_url' => 'https://example.com/police',
                            ],
                        ],
                    ]),
                ]],
            ]),
        ]);

        $this->actingAs($owner)
            ->get('/tours/'.$tour->slug.'/map')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('nearby', 1)
                ->where('nearby.0.name', 'Sreemangal Police Station')
                ->where('nearby.0.kind_label', 'Police stations')
            );
    }

    public function test_nearby_services_are_not_shown_without_a_provider(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tripWithPlaces($owner);

        config()->set('services.anthropic.key', null);

        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->get('/tours/'.$tour->slug.'/map')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('nearby', 0));
    }
}
