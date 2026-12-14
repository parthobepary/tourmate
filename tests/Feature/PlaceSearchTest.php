<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\SavedPlace;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Finding places, and keeping them.
 *
 * The rule this file exists to pin down: **a place a provider
 * confirmed and a place somebody wrote are different things**, and the
 * app never pretends the second is the first.
 */
class PlaceSearchTest extends TestCase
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
    private function providerPlace(string $name = 'Sajek Valley', ?float $latitude = 23.9, ?float $longitude = 92.3): array
    {
        return [
            'name' => $name,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'address' => 'Sajek, Moulvibazar',
            'locality' => 'Sreemangal',
            'category' => 'viewpoint',
            'source_url' => 'https://example.com/sajek',
        ];
    }

    public function test_guests_can_search_for_a_place(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([$this->providerPlace()])),
        ]);

        $this->get('/places?q=sajek')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Places/Index')
                ->has('places', 1)
                ->where('places.0.name', 'Sajek Valley')
                ->where('places.0.is_verified', true)
            );
    }

    public function test_a_provider_place_is_saved_as_a_verified_place(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([$this->providerPlace()])),
        ]);

        $this->get('/places?q=sajek')->assertOk();

        $this->assertDatabaseHas('places', [
            'name' => 'Sajek Valley',
            'kind' => Place::KIND_PROVIDER,
            'locality' => 'Sreemangal',
        ]);

        $place = Place::query()->where('name', 'Sajek Valley')->firstOrFail();

        $this->assertNotNull($place->verified_at);
        $this->assertSame(23.9, (float) $place->latitude);
    }

    public function test_a_place_with_no_position_is_not_given_one(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([
                $this->providerPlace('The tea stall', null, null),
            ])),
        ]);

        $this->get('/places?q=tea')->assertOk();

        $place = Place::query()->where('name', 'The tea stall')->firstOrFail();

        // The provider gave no coordinates, so there are none. A
        // marker in the wrong place is worse than no marker.
        $this->assertNull($place->latitude);
        $this->assertNull($place->longitude);
        $this->assertFalse($place->hasPosition());
    }

    public function test_half_a_position_is_thrown_away(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([
                // A latitude with no longitude is not a position.
                $this->providerPlace('Half a place', 23.9, null),
            ])),
        ]);

        $this->get('/places?q=half')->assertOk();

        $place = Place::query()->where('name', 'Half a place')->firstOrFail();

        $this->assertNull($place->latitude);
        $this->assertNull($place->longitude);
    }

    public function test_a_position_outside_the_world_is_dropped(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([
                $this->providerPlace('Impossible', 223.9, 92.3),
            ])),
        ]);

        $this->get('/places?q=impossible')->assertOk();

        $place = Place::query()->where('name', 'Impossible')->firstOrFail();

        $this->assertNull($place->latitude);
        $this->assertNull($place->longitude);
    }

    public function test_a_place_somebody_wrote_is_not_verified(): void
    {
        $user = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        // Nobody is asked. The place is written by a traveller, so it
        // has a name and nothing else.
        Http::preventStrayRequests();

        $this->actingAs($user)
            ->post('/tours/'.$tour->slug.'/places', [
                'name' => 'The tea stall near the bus stand',
            ])
            ->assertRedirect();

        // The lookup found nothing, so nothing was added.
        $this->assertDatabaseMissing('tour_places', [
            'tour_plan_id' => $tour->id,
        ]);
    }

    public function test_a_traveller_can_save_a_place_to_their_wishlist(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create([
            'name' => 'Sajek Valley',
            'kind' => Place::KIND_PROVIDER,
        ]);

        $this->actingAs($user)
            ->post('/places/saved', [
                'place_id' => $place->id,
                'name' => $place->name,
                'note' => 'For the day we go up',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('saved_places', [
            'user_id' => $user->id,
            'place_id' => $place->id,
            'note' => 'For the day we go up',
        ]);
    }

    public function test_the_wishlist_is_private(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $place = Place::factory()->create();

        SavedPlace::query()->create([
            'user_id' => $owner->id,
            'place_id' => $place->id,
        ]);

        // The owner sees it.
        $this->actingAs($owner)
            ->get('/my-places')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('places', 1));

        // Somebody else does not.
        $this->actingAs($other)
            ->get('/my-places')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('places', 0));
    }

    public function test_guests_cannot_save_a_place(): void
    {
        // A guest is turned away to the login page. Nothing is saved.
        $this->post('/places/saved', ['name' => 'Sajek Valley'])->assertRedirect();

        $this->assertDatabaseCount('saved_places', 0);
    }

    public function test_a_place_can_be_taken_off_the_wishlist(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create();

        SavedPlace::query()->create([
            'user_id' => $user->id,
            'place_id' => $place->id,
        ]);

        $this->actingAs($user)
            ->delete('/places/'.$place->id.'/saved')
            ->assertRedirect();

        $this->assertDatabaseMissing('saved_places', [
            'user_id' => $user->id,
            'place_id' => $place->id,
        ]);
    }

    public function test_somebody_elses_place_cannot_be_taken_off_your_wishlist(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $place = Place::factory()->create();

        SavedPlace::query()->create([
            'user_id' => $owner->id,
            'place_id' => $place->id,
        ]);

        $this->actingAs($other)
            ->delete('/places/'.$place->id.'/saved')
            ->assertRedirect();

        // The owner's row is untouched.
        $this->assertDatabaseHas('saved_places', [
            'user_id' => $owner->id,
            'place_id' => $place->id,
        ]);
    }

    public function test_the_same_place_is_never_saved_twice(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create();

        foreach ([1, 2] as $ignored) {
            $this->actingAs($user)->post('/places/saved', [
                'place_id' => $place->id,
                'name' => $place->name,
            ]);
        }

        $this->assertDatabaseCount('saved_places', 1);
    }

    public function test_without_a_key_the_search_still_works(): void
    {
        config()->set('services.anthropic.key', null);

        // No stray request may leave the app.
        Http::preventStrayRequests();

        // A place we already know is still found.
        Place::factory()->create(['name' => 'Sajek Valley']);

        $this->get('/places?q=sajek')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('places', 1)
                ->where('hasProvider', false)
            );
    }

    public function test_the_search_is_cached(): void
    {
        Cache::flush();

        Http::fake([
            'api.anthropic.com/*' => Http::response($this->answer([$this->providerPlace()])),
        ]);

        $this->get('/places?q=sajek')->assertOk();
        $this->get('/places?q=sajek')->assertOk();

        // The provider was asked once, not twice.
        Http::assertSentCount(1);
    }
}
