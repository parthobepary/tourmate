<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\ItineraryComment;
use App\Models\ItineraryStop;
use App\Models\TourItineraryDay;
use App\Models\TourPlan;
use App\Models\TripExpense;
use App\Models\User;
use App\Support\BudgetComparison;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The trip's plan: the itinerary, the stops, the budget and the notes.
 */
class TripItineraryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A trip with the owner as its planner.
     */
    private function tour(User $owner): TourPlan
    {
        return TourPlan::factory()->create(['user_id' => $owner->id]);
    }

    /**
     * Somebody who has been accepted onto the trip.
     */
    private function traveller(TourPlan $tour): User
    {
        $user = User::factory()->create();

        $tour->interests()->create([
            'user_id' => $user->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        return $user;
    }

    // -----------------------------------------------------------------
    // The stops
    // -----------------------------------------------------------------

    public function test_a_stop_can_be_added_to_a_day(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create([
            'day_number' => 1,
            'title' => 'Travel there',
        ]);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/itinerary/days/{$day->id}/stops", [
                'title' => 'Bus to Bandarban',
                'place' => 'Dhaka',
                'starts_at' => '07:00',
                'ends_at' => '13:00',
                'duration_minutes' => 360,
                'estimated_cost' => 120000,
                'category' => 'transport',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('itinerary_stops', 1);

        $stop = ItineraryStop::first();

        $this->assertSame('Bus to Bandarban', $stop->title);
        $this->assertSame('07:00', $stop->starts_at);
        $this->assertSame(360, $stop->duration_minutes);
        // The cost is an integer count of the minor unit.
        $this->assertSame(120000, $stop->estimated_cost);
        $this->assertSame('transport', $stop->category);
    }

    public function test_a_stop_can_be_changed(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $stop = $day->stops()->create(['title' => 'Bus']);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/itinerary/stops/{$stop->id}", [
                'title' => 'Train to Bandarban',
            ])
            ->assertRedirect();

        $this->assertSame('Train to Bandarban', $stop->fresh()->title);
    }

    public function test_a_stop_can_be_removed(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $stop = $day->stops()->create(['title' => 'Bus']);

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/itinerary/stops/{$stop->id}")
            ->assertRedirect();

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_a_stop_without_a_title_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/itinerary/days/{$day->id}/stops", [
                'title' => '',
            ])
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_a_stop_with_a_nonsense_time_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/itinerary/days/{$day->id}/stops", [
                'title' => 'Bus',
                'starts_at' => 'half past seven',
            ])
            ->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_a_stranger_cannot_add_a_stop(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/itinerary/days/{$day->id}/stops", [
                'title' => 'Bus',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_a_stop_from_another_trip_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $other = $this->tour(User::factory()->create());

        $day = $other->itineraryDays()->create(['day_number' => 1, 'title' => 'Their day']);
        $stop = $day->stops()->create(['title' => 'Their stop']);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/itinerary/stops/{$stop->id}", [
                'title' => 'Mine now',
            ])
            ->assertNotFound();

        $this->assertSame('Their stop', $stop->fresh()->title);
    }

    // -----------------------------------------------------------------
    // The order
    // -----------------------------------------------------------------

    public function test_a_stop_can_be_moved_up(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $first = $day->stops()->create(['title' => 'First', 'position' => 0]);
        $second = $day->stops()->create(['title' => 'Second', 'position' => 1]);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/itinerary/stops/{$second->id}/move", [
                'direction' => 'up',
            ])
            ->assertRedirect();

        $this->assertSame(
            ['Second', 'First'],
            $day->stops()->get()->pluck('title')->all(),
        );
    }

    public function test_a_stop_can_be_moved_down(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $first = $day->stops()->create(['title' => 'First', 'position' => 0]);
        $second = $day->stops()->create(['title' => 'Second', 'position' => 1]);
        $third = $day->stops()->create(['title' => 'Third', 'position' => 2]);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/itinerary/stops/{$first->id}/move", [
                'direction' => 'down',
            ])
            ->assertRedirect();

        $this->assertSame(
            ['Second', 'First', 'Third'],
            $day->stops()->get()->pluck('title')->all(),
        );
    }

    public function test_the_first_stop_cannot_be_moved_up(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $first = $day->stops()->create(['title' => 'First', 'position' => 0]);
        $second = $day->stops()->create(['title' => 'Second', 'position' => 1]);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/itinerary/stops/{$first->id}/move", [
                'direction' => 'up',
            ])
            ->assertRedirect();

        // Nothing moved, and nothing broke.
        $this->assertSame(
            ['First', 'Second'],
            $day->stops()->get()->pluck('title')->all(),
        );
    }

    public function test_the_last_stop_cannot_be_moved_down(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $first = $day->stops()->create(['title' => 'First', 'position' => 0]);
        $second = $day->stops()->create(['title' => 'Second', 'position' => 1]);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/itinerary/stops/{$second->id}/move", [
                'direction' => 'down',
            ])
            ->assertRedirect();

        $this->assertSame(
            ['First', 'Second'],
            $day->stops()->get()->pluck('title')->all(),
        );
    }

    // -----------------------------------------------------------------
    // The composer
    // -----------------------------------------------------------------

    public function test_the_stops_are_saved_with_the_trip(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/tours', $this->payload([
            'itinerary' => [
                [
                    'day_number' => 1,
                    'title' => 'Travel there',
                    'description' => null,
                    'place' => 'Dhaka',
                    'stops' => [
                        [
                            'title' => 'Bus to Bandarban',
                            'place' => 'Dhaka',
                            'starts_at' => '07:00',
                            'ends_at' => '13:00',
                            'duration_minutes' => 360,
                            'note' => null,
                            'estimated_cost' => 120000,
                            'category' => 'transport',
                        ],
                        [
                            'title' => 'Check in',
                            'place' => 'Bandarban',
                            'starts_at' => '15:00',
                            'ends_at' => null,
                            'duration_minutes' => null,
                            'note' => null,
                            'estimated_cost' => null,
                            'category' => 'accommodation',
                        ],
                    ],
                ],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('tour_itinerary_days', 1);
        $this->assertDatabaseCount('itinerary_stops', 2);

        $stops = TourItineraryDay::first()->stops;

        $this->assertSame('Bus to Bandarban', $stops->first()->title);
        $this->assertSame(0, $stops->first()->position);
        $this->assertSame('Check in', $stops->last()->title);
        $this->assertSame(1, $stops->last()->position);
    }

    public function test_a_blank_stop_is_dropped(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/tours', $this->payload([
            'itinerary' => [
                [
                    'day_number' => 1,
                    'title' => 'Travel there',
                    'description' => null,
                    'place' => null,
                    'stops' => [
                        ['title' => 'Bus to Bandarban'],
                        ['title' => '   ', 'place' => 'Nowhere'],
                    ],
                ],
            ],
        ]))->assertRedirect();

        // The blank row is gone.
        $this->assertDatabaseCount('itinerary_stops', 1);
        $this->assertSame(
            ['Bus to Bandarban'],
            TourItineraryDay::first()->stops->pluck('title')->all(),
        );
    }

    public function test_a_stop_that_is_sent_back_keeps_its_id(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $stop = $day->stops()->create(['title' => 'Bus']);

        $this->actingAs($owner)->patch("/tours/{$tour->slug}", $this->payload([
            'itinerary' => [
                [
                    'id' => $day->id,
                    'day_number' => 1,
                    'title' => 'Day one',
                    'description' => null,
                    'place' => null,
                    'stops' => [
                        ['id' => $stop->id, 'title' => 'Bus and a boat'],
                    ],
                ],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('itinerary_stops', 1);
        $this->assertSame('Bus and a boat', $stop->fresh()->title);
    }

    public function test_a_dropped_stop_is_removed(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $day->stops()->create(['title' => 'Bus']);
        $day->stops()->create(['title' => 'Boat']);

        $this->actingAs($owner)->patch("/tours/{$tour->slug}", $this->payload([
            'itinerary' => [
                [
                    'id' => $day->id,
                    'day_number' => 1,
                    'title' => 'Day one',
                    'description' => null,
                    'place' => null,
                    'stops' => [
                        ['title' => 'Bus'],
                    ],
                ],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('itinerary_stops', 1);
        $this->assertSame('Bus', $tour->fresh()->itineraryDays->first()->stops->first()->title);
    }

    public function test_an_error_lands_on_the_right_stop(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/tours', $this->payload([
            'itinerary' => [
                [
                    'day_number' => 1,
                    'title' => 'Travel there',
                    'description' => null,
                    'place' => null,
                    'stops' => [
                        ['title' => 'Bus to Bandarban'],
                        ['title' => 'Check in', 'starts_at' => 'half past nine'],
                    ],
                ],
            ],
        ]))->assertSessionHasErrors('itinerary.0.stops.1.starts_at');

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_the_ui_key_never_reaches_the_database(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/tours', $this->payload([
            'itinerary' => [
                [
                    'day_number' => 1,
                    'title' => 'Travel there',
                    'description' => null,
                    'place' => null,
                    'stops' => [
                        ['title' => 'Bus to Bandarban', '_key' => 'stop-0'],
                    ],
                ],
            ],
        ]))->assertRedirect();

        $stop = ItineraryStop::first();

        $this->assertArrayNotHasKey('_key', $stop->getAttributes());
    }

    public function test_the_composer_sends_the_amounts_in_the_small_unit(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $day->stops()->create(['title' => 'Bus', 'estimated_cost' => 140000]);
        $tour->budgetEstimates()->create(['category' => 'transport', 'estimated_amount' => 280000]);

        // The composer shows whole amounts, so the browser scales them
        // back up on the way in. The server only ever sees the small
        // unit, and the scale is sent so the browser knows the factor.
        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/edit")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TourPlans/Edit')
                ->where('scales.BDT', 100)
                // The stored amount is in the small unit, and the
                // browser divides it by the scale to show a whole
                // amount.
                ->where('content.itinerary.0.stops.0.estimated_cost', 140000)
                ->where('content.budget_estimates.0.estimated_amount', 280000)
            );
    }

    public function test_the_plan_page_sends_the_currency_scale(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/itinerary")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TripItinerary/Index')
                ->where('scale', 100)
            );
    }

    // -----------------------------------------------------------------
    // The budget
    // -----------------------------------------------------------------

    public function test_a_budget_estimate_is_saved(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)->post('/tours', $this->payload([
            'budget_estimates' => [
                ['category' => 'transport', 'estimated_amount' => 500000, 'is_per_person' => false, 'note' => 'The bus'],
                ['category' => 'food', 'estimated_amount' => 200000, 'is_per_person' => true, 'note' => null],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('budget_estimates', 2);
        $this->assertDatabaseHas('budget_estimates', ['category' => 'transport', 'estimated_amount' => 500000]);
    }

    public function test_a_budget_estimate_can_be_changed(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->budgetEstimates()->create([
            'category' => 'transport',
            'estimated_amount' => 100000,
        ]);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/itinerary/budget", [
                'category' => 'transport',
                'estimated_amount' => 250000,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('budget_estimates', 1);
        $this->assertSame(250000, $tour->budgetEstimates()->first()->estimated_amount);
    }

    public function test_a_budget_estimate_can_be_removed(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->budgetEstimates()->create([
            'category' => 'transport',
            'estimated_amount' => 100000,
        ]);

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/itinerary/budget", [
                'category' => 'transport',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('budget_estimates', 0);
    }

    public function test_an_unknown_budget_heading_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/itinerary/budget", [
                'category' => 'yachts',
                'estimated_amount' => 100000,
            ])
            ->assertSessionHasErrors('category');

        $this->assertDatabaseCount('budget_estimates', 0);
    }

    public function test_a_stranger_cannot_change_the_budget(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/itinerary/budget", [
                'category' => 'transport',
                'estimated_amount' => 100000,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('budget_estimates', 0);
    }

    // -----------------------------------------------------------------
    // The estimate and the actual spending
    // -----------------------------------------------------------------

    public function test_the_estimate_and_the_spending_stay_apart(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->budgetEstimates()->create([
            'category' => 'transport',
            'estimated_amount' => 500000,
        ]);

        $tour->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Bus tickets',
            'amount' => 300000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => now()->toDateString(),
        ]);

        // The estimate is still the estimate, and the expense is still
        // the expense. Neither rewrote the other.
        $this->assertSame(500000, $tour->budgetEstimates()->first()->estimated_amount);
        $this->assertSame(300000, $tour->expenses()->first()->amount);
    }

    public function test_the_comparison_shows_the_difference(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->budgetEstimates()->create([
            'category' => 'transport',
            'estimated_amount' => 500000,
        ]);

        $tour->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Bus tickets',
            'amount' => 300000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => now()->toDateString(),
        ]);

        $comparison = BudgetComparison::make(
            $tour->budgetEstimates,
            $tour->expenses,
            'BDT',
            1,
        );

        $row = collect($comparison->rows())->firstWhere('category', 'transport');

        $this->assertSame(500000, $row['planned']);
        $this->assertSame(300000, $row['spent']);
        $this->assertSame(200000, $row['difference']);
        $this->assertFalse($row['is_over']);
    }

    public function test_the_comparison_notices_an_overspend(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->budgetEstimates()->create([
            'category' => 'food',
            'estimated_amount' => 100000,
        ]);

        $tour->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Dinner',
            'amount' => 250000,
            'currency' => 'BDT',
            'category' => 'food',
            'spent_on' => now()->toDateString(),
        ]);

        $comparison = BudgetComparison::make(
            $tour->budgetEstimates,
            $tour->expenses,
            'BDT',
            1,
        );

        $row = collect($comparison->rows())->firstWhere('category', 'food');

        $this->assertSame(-150000, $row['difference']);
        $this->assertTrue($row['is_over']);
        $this->assertTrue($comparison->toArray()['is_over']);
    }

    public function test_a_per_person_estimate_is_scaled_to_the_group(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->budgetEstimates()->create([
            'category' => 'food',
            'estimated_amount' => 100000,
            'is_per_person' => true,
        ]);

        $tour->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Dinner',
            'amount' => 400000,
            'currency' => 'BDT',
            'category' => 'food',
            'spent_on' => now()->toDateString(),
        ]);

        // Four people at 1000 taka each is 4000 taka for the group.
        $comparison = BudgetComparison::make(
            $tour->budgetEstimates,
            $tour->expenses,
            'BDT',
            4,
        );

        $row = collect($comparison->rows())->firstWhere('category', 'food');

        $this->assertSame(400000, $row['planned']);
        $this->assertSame(400000, $row['spent']);
        $this->assertSame(0, $row['difference']);
        $this->assertFalse($row['is_over']);
    }

    public function test_a_heading_with_spending_and_no_estimate_still_shows(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Souvenirs',
            'amount' => 50000,
            'currency' => 'BDT',
            'category' => 'shopping',
            'spent_on' => now()->toDateString(),
        ]);

        $comparison = BudgetComparison::make(
            $tour->budgetEstimates,
            $tour->expenses,
            'BDT',
            1,
        );

        $row = collect($comparison->rows())->firstWhere('category', 'shopping');

        $this->assertNotNull($row);
        $this->assertFalse($row['has_estimate']);
        $this->assertSame(50000, $row['spent']);
        $this->assertSame(-50000, $row['difference']);
    }

    // -----------------------------------------------------------------
    // The notes
    // -----------------------------------------------------------------

    public function test_a_note_can_be_added(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/itinerary/comments", [
                'body' => 'Could we move the hike to day two?',
                'is_suggestion' => true,
                'tour_itinerary_day_id' => $day->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('itinerary_comments', 1);

        $comment = ItineraryComment::first();

        $this->assertTrue($comment->is_suggestion);
        $this->assertSame($day->id, $comment->tour_itinerary_day_id);
    }

    public function test_a_traveller_may_add_a_note(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/itinerary/comments", [
                'body' => 'I can bring the tent.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('itinerary_comments', 1);
    }

    public function test_a_stranger_cannot_add_a_note(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/itinerary/comments", [
                'body' => 'Hello.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('itinerary_comments', 0);
    }

    public function test_a_note_cannot_point_at_another_trips_day(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $other = $this->tour(User::factory()->create());

        $theirDay = $other->itineraryDays()->create(['day_number' => 1, 'title' => 'Their day']);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/itinerary/comments", [
                'body' => 'Hello.',
                'tour_itinerary_day_id' => $theirDay->id,
            ])
            ->assertRedirect();

        // The day is not this trip's, so the note is not attached to it.
        $this->assertNull(ItineraryComment::first()->tour_itinerary_day_id);
    }

    public function test_a_suggestion_can_be_resolved(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $comment = $tour->itineraryComments()->create([
            'user_id' => $owner->id,
            'body' => 'Move the hike.',
            'is_suggestion' => true,
        ]);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/itinerary/comments/{$comment->id}", [
                'is_resolved' => true,
            ])
            ->assertRedirect();

        $this->assertTrue($comment->fresh()->is_resolved);
    }

    public function test_a_traveller_cannot_resolve_a_suggestion(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $comment = $tour->itineraryComments()->create([
            'user_id' => $owner->id,
            'body' => 'Move the hike.',
            'is_suggestion' => true,
        ]);

        $this->actingAs($traveller)
            ->patch("/tours/{$tour->slug}/itinerary/comments/{$comment->id}", [
                'is_resolved' => true,
            ])
            ->assertForbidden();

        $this->assertFalse($comment->fresh()->is_resolved);
    }

    public function test_the_author_can_remove_their_own_note(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);

        $comment = $tour->itineraryComments()->create([
            'user_id' => $traveller->id,
            'body' => 'I can bring the tent.',
        ]);

        $this->actingAs($traveller)
            ->delete("/tours/{$tour->slug}/itinerary/comments/{$comment->id}")
            ->assertRedirect();

        $this->assertDatabaseCount('itinerary_comments', 0);
    }

    public function test_somebody_else_cannot_remove_a_note(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $traveller = $this->traveller($tour);
        $other = $this->traveller($tour);

        $comment = $tour->itineraryComments()->create([
            'user_id' => $traveller->id,
            'body' => 'I can bring the tent.',
        ]);

        $this->actingAs($other)
            ->delete("/tours/{$tour->slug}/itinerary/comments/{$comment->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('itinerary_comments', 1);
    }

    // -----------------------------------------------------------------
    // The page
    // -----------------------------------------------------------------

    public function test_the_plan_page_shows_the_itinerary_and_the_budget(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Travel there']);
        $day->stops()->create([
            'title' => 'Bus to Bandarban',
            'estimated_cost' => 120000,
            'category' => 'transport',
        ]);

        $tour->budgetEstimates()->create([
            'category' => 'transport',
            'estimated_amount' => 500000,
        ]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/itinerary")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TripItinerary/Index')
                ->has('itinerary', 1)
                ->where('itinerary.0.title', 'Travel there')
                ->has('itinerary.0.stops', 1)
                ->where('itinerary.0.stops.0.title', 'Bus to Bandarban')
                ->where('budget.planned_total', 500000)
                ->where('budget.spent_total', 0)
                ->where('budget.difference_total', 500000)
            );
    }

    public function test_a_stranger_cannot_see_the_plan_page(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/itinerary")
            ->assertForbidden();
    }

    public function test_a_guest_cannot_see_the_plan_page(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->get("/tours/{$tour->slug}/itinerary")
            ->assertRedirect(route('login'));
    }

    // -----------------------------------------------------------------
    // The AI draft
    // -----------------------------------------------------------------

    public function test_the_assistant_drafts_a_plan_without_saving_it(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'days' => [
                            [
                                'title' => 'Up the hill',
                                'description' => 'The walk everyone came for.',
                                'stops' => [
                                    [
                                        'title' => 'Breakfast',
                                        'place' => 'The guesthouse',
                                        'starts_at' => '08:00',
                                        'ends_at' => '09:00',
                                        'duration_minutes' => 60,
                                        'estimated_cost' => 20000,
                                        'category' => 'food',
                                    ],
                                ],
                            ],
                        ],
                        'budget' => [
                            ['category' => 'food', 'estimated_amount' => 100000, 'is_per_person' => true],
                        ],
                        'notes' => 'A gentle first day.',
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest", [
                'preferences' => 'Quiet places',
            ]);

        $response->assertOk();

        $response->assertJsonPath('days.0.title', 'Up the hill');
        $response->assertJsonPath('days.0.stops.0.title', 'Breakfast');
        $response->assertJsonPath('budget.0.category', 'food');

        // Nothing was saved. The draft is a proposal.
        $this->assertDatabaseCount('itinerary_stops', 0);
        $this->assertDatabaseCount('budget_estimates', 0);
    }

    public function test_a_thinking_block_before_the_answer_does_not_hide_it(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        // A model that thinks first puts a thinking block at the front
        // of the message and the answer after it. Reading the first
        // block alone finds no text at all.
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    [
                        'type' => 'thinking',
                        'thinking' => 'The trip runs for three days, so three days.',
                        'signature' => 'abc',
                    ],
                    [
                        'type' => 'text',
                        'text' => json_encode([
                            'days' => [
                                ['title' => 'Up the hill'],
                            ],
                        ]),
                    ],
                ],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest");

        $response->assertOk();
        $response->assertJsonPath('error', null);
        $response->assertJsonPath('days.0.title', 'Up the hill');
    }

    public function test_an_answer_cut_off_short_produces_a_safe_error(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        // The model thought for the whole budget and never got to the
        // answer. There is nothing to show, and the user is told so.
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'stop_reason' => 'max_tokens',
                'content' => [
                    [
                        'type' => 'thinking',
                        'thinking' => 'Thinking about the days…',
                        'signature' => 'abc',
                    ],
                ],
            ]),
        ]);

        $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest")
            ->assertOk()
            ->assertJsonPath('error', 'The assistant did not return a usable draft. Your plan is unchanged.');
    }

    public function test_the_draft_shows_the_amounts_in_the_currency(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'days' => [
                            [
                                'title' => 'Up the hill',
                                'stops' => [
                                    ['title' => 'Breakfast', 'estimated_cost' => 20000],
                                    ['title' => 'A free walk', 'estimated_cost' => null],
                                ],
                            ],
                        ],
                        'budget' => [
                            ['category' => 'food', 'estimated_amount' => 100000],
                        ],
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest");

        $response->assertOk();

        // The amounts are formatted on the server, so the browser shows
        // a taka amount and not a count of paisa.
        $response->assertJsonPath('days.0.stops.0.estimated_cost_display', '৳ 200.00');
        $response->assertJsonPath('days.0.stops.1.estimated_cost_display', null);
        $response->assertJsonPath('budget.0.estimated_amount_display', '৳ 1,000.00');
    }

    public function test_the_draft_is_handed_to_the_composer_without_being_saved(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/draft", [
                'days' => [
                    [
                        'day_number' => 1,
                        'title' => 'Up the hill',
                        'stops' => [
                            [
                                'title' => 'Breakfast',
                                'place' => 'The guesthouse',
                                'starts_at' => '08:00',
                                'duration_minutes' => 60,
                                'estimated_cost' => 20000,
                                'category' => 'food',
                            ],
                        ],
                    ],
                ],
                'budget' => [
                    ['category' => 'food', 'estimated_amount' => 100000],
                ],
            ])
            ->assertOk();

        // The draft is still only a proposal.
        $this->assertDatabaseCount('itinerary_stops', 0);
        $this->assertDatabaseCount('budget_estimates', 0);

        // The composer opens with the draft in it.
        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/edit")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TourPlans/Edit')
                ->where('content.itinerary.0.title', 'Up the hill')
                ->where('content.itinerary.0.stops.0.title', 'Breakfast')
                ->where('content.itinerary.0.stops.0.estimated_cost', 20000)
                ->where('content.budget_estimates.0.category', 'food')
                ->where('content.budget_estimates.0.estimated_amount', 100000)
            );

        // The draft is used once. A second visit shows the trip's own
        // content again.
        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/edit")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('content.itinerary', [])
                ->where('content.budget_estimates', [])
            );
    }

    public function test_a_draft_for_another_trip_is_ignored(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $other = $this->tour($owner);

        $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/draft", [
                'days' => [['day_number' => 1, 'title' => 'Up the hill']],
            ])
            ->assertOk();

        $this->actingAs($owner)
            ->get("/tours/{$other->slug}/edit")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('content.itinerary', [])
            );
    }

    public function test_a_stranger_cannot_hand_a_draft_to_the_composer(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->postJson("/tours/{$tour->slug}/itinerary/draft", [
                'days' => [['day_number' => 1, 'title' => 'Up the hill']],
            ])
            ->assertForbidden();
    }

    public function test_a_malformed_answer_produces_a_safe_error(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => 'this is not json at all',
                ]],
            ]),
        ]);

        $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest")
            ->assertOk()
            ->assertJsonPath('error', 'The assistant did not return a usable draft. Your plan is unchanged.');

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_an_api_failure_produces_a_safe_error(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response('server error', 500),
        ]);

        $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest")
            ->assertOk()
            ->assertJsonPath('error', 'The assistant could not be reached. Your plan is unchanged.');

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_a_model_that_cannot_be_reached_produces_a_safe_error(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        // The request never arrives — a timeout, a dropped connection.
        // The retry has to look at the exception without assuming it
        // carries a response, because this one does not.
        Http::fake([
            'api.anthropic.com/*' => fn () => throw new ConnectionException('Connection timed out'),
        ]);

        $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest")
            ->assertOk()
            ->assertJsonPath('error', 'The assistant could not be reached. Your plan is unchanged.');

        $this->assertDatabaseCount('itinerary_stops', 0);
    }

    public function test_a_day_the_model_invented_beyond_the_trip_is_dropped(): void
    {
        $owner = User::factory()->create();

        $tour = TourPlan::factory()->create([
            'user_id' => $owner->id,
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeek()->addDays(1)->toDateString(),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'days' => [
                            ['title' => 'Day one'],
                            ['title' => 'Day two'],
                            ['title' => 'Day three'],
                            ['title' => 'Day four'],
                        ],
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest");

        // The trip runs for two days, so the model does not get to add
        // two more.
        $response->assertJsonCount(2, 'days');
        $response->assertJsonPath('days.0.day_number', 1);
        $response->assertJsonPath('days.1.day_number', 2);
    }

    public function test_a_day_without_a_title_is_dropped(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'days' => [
                            ['title' => '   '],
                            ['title' => 'A real day'],
                        ],
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest");

        $response->assertJsonCount(1, 'days');
        $response->assertJsonPath('days.0.title', 'A real day');
    }

    public function test_a_stop_with_a_nonsense_time_or_cost_is_cleaned(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'days' => [
                            [
                                'title' => 'Up the hill',
                                'stops' => [
                                    [
                                        'title' => 'Breakfast',
                                        'starts_at' => 'morning',
                                        'estimated_cost' => 'lots',
                                        'category' => 'nonsense',
                                    ],
                                ],
                            ],
                        ],
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest");

        $response->assertJsonPath('days.0.stops.0.starts_at', null);
        // A cost that is not a number is dropped, not turned into zero.
        $response->assertJsonPath('days.0.stops.0.estimated_cost', null);
        $response->assertJsonPath('days.0.stops.0.category', 'other');
    }

    public function test_a_stranger_cannot_ask_for_a_draft(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = $this->tour($owner);

        Http::preventStrayRequests();

        $this->actingAs($stranger)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest")
            ->assertForbidden();
    }

    public function test_the_stops_of_a_draft_are_in_time_order(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'days' => [
                            [
                                'title' => 'Up the hill',
                                'stops' => [
                                    // The model wrote the ride after the
                                    // lunch it belongs before.
                                    ['title' => 'Lunch', 'starts_at' => '13:00'],
                                    ['title' => 'Ride back', 'starts_at' => '11:00'],
                                    ['title' => 'Breakfast', 'starts_at' => '08:00'],
                                ],
                            ],
                        ],
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest");

        // A day is read top to bottom, so the stops come back in the
        // order they happen.
        $response->assertJsonPath('days.0.stops.0.title', 'Breakfast');
        $response->assertJsonPath('days.0.stops.1.title', 'Ride back');
        $response->assertJsonPath('days.0.stops.2.title', 'Lunch');

        // And the positions agree with the order.
        $response->assertJsonPath('days.0.stops.0.position', 0);
        $response->assertJsonPath('days.0.stops.1.position', 1);
        $response->assertJsonPath('days.0.stops.2.position', 2);
    }

    public function test_a_stop_without_a_time_goes_to_the_end_of_the_day(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'days' => [
                            [
                                'title' => 'Up the hill',
                                'stops' => [
                                    ['title' => 'A wander with no hour'],
                                    ['title' => 'Lunch', 'starts_at' => '13:00'],
                                ],
                            ],
                        ],
                    ]),
                ]],
            ]),
        ]);

        $response = $this->actingAs($owner)
            ->postJson("/tours/{$tour->slug}/itinerary/suggest");

        // A stop with no planned time has nowhere to sit in the order,
        // so it goes after the timed part of the day.
        $response->assertJsonPath('days.0.stops.0.title', 'Lunch');
        $response->assertJsonPath('days.0.stops.1.title', 'A wander with no hour');
    }

    public function test_a_stops_time_is_a_time_and_not_a_date(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create([
            'day_number' => 1,
            'title' => 'Up the hill',
        ]);

        $stop = $day->stops()->create([
            'title' => 'Breakfast',
            'starts_at' => '08:00',
            'ends_at' => '09:00',
            'position' => 0,
        ]);

        // The column holds a time of day. Casting it as a date would
        // glue today's date onto it, and the value would then read
        // differently from one day to the next.
        $this->assertSame('08:00', $stop->fresh()->starts_at);
        $this->assertSame('09:00', $stop->fresh()->ends_at);

        // And the plan page shows the time, not a date.
        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/itinerary")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('itinerary.0.stops.0.starts_at', '08:00')
                ->where('itinerary.0.stops.0.ends_at', '09:00')
            );
    }

    // -----------------------------------------------------------------
    // The cleanup
    // -----------------------------------------------------------------

    public function test_deleting_a_trip_removes_its_plan(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $day = $tour->itineraryDays()->create(['day_number' => 1, 'title' => 'Day one']);
        $day->stops()->create(['title' => 'Bus']);

        $tour->budgetEstimates()->create([
            'category' => 'transport',
            'estimated_amount' => 100000,
        ]);

        $tour->itineraryComments()->create([
            'user_id' => $owner->id,
            'body' => 'A note.',
        ]);

        $tour->delete();

        $this->assertDatabaseCount('itinerary_stops', 0);
        $this->assertDatabaseCount('budget_estimates', 0);
        $this->assertDatabaseCount('itinerary_comments', 0);
    }

    /**
     * A valid trip form, plus whatever the test wants to change.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sajek Hill Trek',
            'destination' => 'Sajek, Bandarban',
            'departure_from' => 'Dhaka',
            'description' => 'Three days in the hills.',
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeek()->addDays(2)->toDateString(),
            'budget_min' => 4000,
            'budget_max' => 8000,
            'max_members' => 8,
        ], $overrides);
    }
}
