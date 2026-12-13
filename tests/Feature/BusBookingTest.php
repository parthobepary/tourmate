<?php

namespace Tests\Feature;

use App\Models\BusBooking;
use App\Models\BusProvider;
use App\Models\BusService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusBookingTest extends TestCase
{
    use RefreshDatabase;

    private function service(): BusService
    {
        return BusService::factory()->create([
            'provider_id' => BusProvider::factory()->create()->id,
            'from_terminal' => 'Dhaka',
            'to_terminal' => 'Chattogram',
            'departure_time' => '08:00:00',
        ]);
    }

    public function test_guests_cannot_save_a_service(): void
    {
        $service = $this->service();

        $this->post("/buses/{$service->id}/bookings")
            ->assertRedirect('/login');
    }

    public function test_a_service_can_be_saved_to_the_panel(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        $this->actingAs($user)
            ->post("/buses/{$service->id}/bookings", ['travel_date' => '2026-12-25'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bus_bookings', [
            'user_id' => $user->id,
            'bus_service_id' => $service->id,
            'provider_id' => $service->provider_id,
            'status' => BusBooking::STATUS_PLANNED,
            'seats' => 1,
        ]);

        $this->assertSame('2026-12-25', BusBooking::query()->firstOrFail()->travel_date->toDateString());
    }

    public function test_a_saved_service_defaults_to_today_and_one_seat(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        $this->actingAs($user)->post("/buses/{$service->id}/bookings");

        $booking = BusBooking::query()->firstOrFail();

        $this->assertSame(now()->toDateString(), $booking->travel_date->toDateString());
        $this->assertSame(1, $booking->seats);
    }

    public function test_the_panel_shows_the_saved_bookings(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        $this->actingAs($user)->post("/buses/{$service->id}/bookings");

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('bookings', 1)
                ->where('bookings.0.provider', $service->provider->name)
                ->where('bookings.0.from', 'Dhaka')
                ->where('bookings.0.to', 'Chattogram')
                ->where('bookings.0.status', 'planned')
            );
    }

    public function test_the_panel_carries_the_operator_booking_link(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        $this->actingAs($user)->post("/buses/{$service->id}/bookings");

        $booking = BusBooking::query()->firstOrFail();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('bookings.0.url', $booking->toPanelArray()['url'])
                ->where('bookings.0.phone', $booking->toPanelArray()['phone'])
            );
    }

    public function test_the_status_and_the_reference_can_be_changed(): void
    {
        $user = User::factory()->create();
        $booking = BusBooking::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->patch("/bus-bookings/{$booking->id}", [
                'status' => 'booked',
                'reference' => 'GL-9F2K11',
                'notes' => 'Seat 4, window.',
            ])
            ->assertRedirect();

        $booking->refresh();

        $this->assertSame('booked', $booking->status);
        $this->assertSame('GL-9F2K11', $booking->reference);
        $this->assertSame('Seat 4, window.', $booking->notes);
    }

    public function test_the_status_must_be_one_of_the_known_ones(): void
    {
        $user = User::factory()->create();
        $booking = BusBooking::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->patch("/bus-bookings/{$booking->id}", ['status' => 'flying'])
            ->assertSessionHasErrors('status');

        $this->assertSame('planned', $booking->fresh()->status);
    }

    public function test_a_booking_can_be_removed(): void
    {
        $user = User::factory()->create();
        $booking = BusBooking::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->delete("/bus-bookings/{$booking->id}")
            ->assertRedirect();

        $this->assertDatabaseCount('bus_bookings', 0);
    }

    public function test_nobody_else_can_change_a_booking(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $booking = BusBooking::factory()->create([
            'user_id' => $owner->id,
            'status' => 'planned',
        ]);

        $this->actingAs($stranger)
            ->patch("/bus-bookings/{$booking->id}", ['status' => 'booked'])
            ->assertForbidden();

        $this->assertSame('planned', $booking->fresh()->status);
    }

    public function test_nobody_else_can_remove_a_booking(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $booking = BusBooking::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($stranger)
            ->delete("/bus-bookings/{$booking->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('bus_bookings', 1);
    }

    public function test_a_booking_is_only_ever_saved_by_its_own_owner(): void
    {
        $user = User::factory()->create();
        $service = $this->service();

        $this->actingAs($user)->post("/buses/{$service->id}/bookings");

        $booking = BusBooking::query()->firstOrFail();

        $this->assertSame($user->id, $booking->user_id);
        $this->assertTrue($user->can('view', $booking));
        $this->assertTrue($user->can('update', $booking));
        $this->assertTrue($user->can('delete', $booking));
    }
}
