<?php

namespace Tests\Feature;

use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The message the server sends back after something happens.
 *
 * The controllers write to the session — "Your interest has been sent
 * to the planner", "The expense was added" — and before this was shared
 * with the front end, the message was written and never seen. These
 * tests pin down that it reaches the page.
 */
class FlashMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_flash_message_is_shared_with_every_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['success' => 'The expense was added.'])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('flash.success', 'The expense was added.')
                ->where('flash.status', null)
                ->where('flash.error', null)
            );
    }

    public function test_an_error_flash_is_shared(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['error' => 'That person cannot be followed.'])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('flash.error', 'That person cannot be followed.')
            );
    }

    public function test_the_flash_is_shared_with_a_guest_too(): void
    {
        $this->withSession(['status' => 'That person is blocked.'])
            ->get('/travellers')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('flash.status', 'That person is blocked.')
            );
    }

    public function test_the_flash_is_empty_when_there_is_nothing_to_say(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('flash.success', null)
                ->where('flash.status', null)
                ->where('flash.error', null)
            );
    }

    public function test_the_flash_is_read_once_and_then_gone(): void
    {
        $reader = User::factory()->create();

        // Somebody else's trip — the planner cannot report their own.
        $trip = TourPlan::factory()->create();

        $this->actingAs($reader)
            ->post('/reports', [
                'reason' => 'spam',
                'tour_plan_id' => $trip->id,
            ])
            ->assertRedirect();

        // The message is on the page the redirect lands on.
        $this->actingAs($reader)
            ->get('/tours/'.$trip->slug)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('flash.status', 'Thank you. We will look at this.')
            );

        // And it is not there on the next page. A message that stayed
        // would be read again and again.
        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('flash.status', null)
            );
    }
}
