<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\TripContribution;
use App\Models\TripExpense;
use App\Models\User;
use App\Support\ExpenseBalance;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TripExpenseTest extends TestCase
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
    // The money itself
    // -----------------------------------------------------------------

    public function test_money_is_stored_as_minor_units(): void
    {
        // 450.50 taka is 45050 paisa. An integer, never a float.
        $this->assertSame(45050, Money::toMinor(450.50));
        $this->assertSame(45050, Money::toMinor('450.50'));
        $this->assertSame(100, Money::toMinor(1));
    }

    public function test_money_rounds_rather_than_truncating(): void
    {
        // Truncating would make 10.005 taka into 1000 paisa and lose a
        // paisa. Rounding keeps it.
        $this->assertSame(1001, Money::toMinor(10.005));
        $this->assertSame(1000, Money::toMinor(10.004));
    }

    public function test_money_formats_without_float_noise(): void
    {
        // A float would render this as 0.3333333333333333.
        $this->assertSame('0.33', Money::format(33));
        $this->assertSame('12.05', Money::format(1205));
        $this->assertSame('1,234.56', Money::format(123456));
        $this->assertSame('-12.05', Money::format(-1205));
    }

    public function test_a_split_always_adds_up_to_the_amount(): void
    {
        // Six people sharing 100 paisa cannot each have a sixth of it,
        // so the remainder is handed out one paisa at a time.
        $shares = Money::split(100, 6);

        $this->assertSame([17, 17, 17, 17, 16, 16], $shares);
        $this->assertSame(100, array_sum($shares));
    }

    public function test_a_split_of_an_exact_amount_is_exact(): void
    {
        $shares = Money::split(300, 3);

        $this->assertSame([100, 100, 100], $shares);
        $this->assertSame(300, array_sum($shares));
    }

    public function test_a_split_of_a_negative_amount_keeps_its_sign(): void
    {
        $shares = Money::split(-100, 3);

        $this->assertSame(-100, array_sum($shares));
        $this->assertSame([-34, -33, -33], $shares);
    }

    public function test_an_unsupported_currency_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::scale('XYZ');
    }

    // -----------------------------------------------------------------
    // Adding an expense
    // -----------------------------------------------------------------

    public function test_a_member_can_add_an_expense(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $this->actingAs($member)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Bus to Chattogram',
                'amount' => '450.50',
                'category' => 'transport',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id, $member->id],
            ])
            ->assertRedirect();

        $expense = TripExpense::query()->firstOrFail();

        $this->assertSame('Bus to Chattogram', $expense->title);
        $this->assertSame(45050, $expense->amount);
        $this->assertSame('transport', $expense->category);
        $this->assertSame($member->id, $expense->user_id);
    }

    public function test_the_shares_of_an_expense_add_up_to_its_amount(): void
    {
        // This is the invariant the whole balance rests on.
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $members = collect([$this->traveller($tour), $this->traveller($tour), $this->traveller($tour)]);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Guest house',
                'amount' => '1000',
                'category' => 'accommodation',
                'spent_on' => '2026-12-20',
                'participants' => $members->push($owner)->pluck('id')->all(),
            ])
            ->assertRedirect();

        $expense = TripExpense::query()->firstOrFail();

        $this->assertSame(100000, $expense->amount);
        $this->assertSame($expense->amount, $expense->sharedTotal());
    }

    public function test_a_stranger_cannot_add_an_expense(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'A cost that is not theirs',
                'amount' => '100',
                'category' => 'food',
                'spent_on' => '2026-12-20',
                'participants' => [$stranger->id],
            ])
            ->assertForbidden();

        $this->assertSame(0, TripExpense::query()->count());
    }

    public function test_a_stranger_cannot_read_the_expenses(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/expenses")
            ->assertForbidden();
    }

    public function test_an_expense_cannot_be_split_between_somebody_who_is_not_on_the_trip(): void
    {
        // The participant list comes from the browser, so a stranger's id
        // could be smuggled in. The server drops it.
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Lunch',
                'amount' => '600',
                'category' => 'food',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id, $stranger->id],
            ])
            ->assertRedirect();

        $expense = TripExpense::query()->firstOrFail();
        $userIds = $expense->participants->pluck('user_id')->all();

        $this->assertContains($owner->id, $userIds);
        $this->assertNotContains($stranger->id, $userIds);
        $this->assertSame($expense->amount, $expense->sharedTotal());
    }

    public function test_an_expense_needs_at_least_one_participant(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Nothing',
                'amount' => '100',
                'category' => 'food',
                'spent_on' => '2026-12-20',
                'participants' => [],
            ])
            ->assertSessionHasErrors('participants');
    }

    public function test_an_expense_needs_an_amount(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Nothing',
                'amount' => '',
                'category' => 'food',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id],
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_a_zero_amount_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Nothing',
                'amount' => '0',
                'category' => 'food',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id],
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_an_expense_cannot_be_split_between_somebody_from_another_trip(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $otherTrip = $this->tour(User::factory()->create());
        $outsider = $this->traveller($otherTrip);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Lunch',
                'amount' => '600',
                'category' => 'food',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id, $outsider->id],
            ])
            ->assertRedirect();

        $expense = TripExpense::query()->firstOrFail();

        $this->assertNotContains($outsider->id, $expense->participants->pluck('user_id')->all());
    }

    // -----------------------------------------------------------------
    // The balance
    // -----------------------------------------------------------------

    public function test_the_balance_says_who_paid_what_and_who_owes_what(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        // The owner paid 1000, split between the two of them.
        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Hotel',
            'amount' => 100000,
            'currency' => 'BDT',
            'category' => 'accommodation',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id, $member->id]);

        $balance = ExpenseBalance::fromExpenses(
            TripExpense::query()->with('participants')->get()
        );

        $balances = $balance->balances();

        $this->assertSame(100000, $balances[$owner->id]['pay']);
        $this->assertSame(50000, $balances[$owner->id]['share']);
        $this->assertSame(50000, $balances[$owner->id]['net']);

        $this->assertSame(0, $balances[$member->id]['pay']);
        $this->assertSame(50000, $balances[$member->id]['share']);
        $this->assertSame(-50000, $balances[$member->id]['net']);
    }

    public function test_a_group_that_is_even_splits_to_nothing(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        // Both of them pay half each. Then nobody is owed anything —
        // each person's share is exactly what they paid.
        foreach ([$owner, $member] as $payer) {
            $expense = TripExpense::query()->create([
                'tour_plan_id' => $tour->id,
                'user_id' => $payer->id,
                'title' => 'Hotel',
                'amount' => 100000,
                'currency' => 'BDT',
                'category' => 'accommodation',
                'spent_on' => '2026-12-20',
            ]);
            $expense->saveShares([$owner->id, $member->id]);
        }

        $balance = ExpenseBalance::fromExpenses(
            TripExpense::query()->with('participants')->get()
        );

        // The two of them split it evenly, so nobody owes anybody.
        $this->assertSame([], $balance->settlements());

        foreach ($balance->balances() as $entry) {
            $this->assertSame(0, $entry['net']);
        }
    }

    public function test_the_settlements_suggest_the_fewest_transfers(): void
    {
        // Three people, three expenses, one clean transfer.
        $a = User::factory()->create();
        $b = User::factory()->create();
        $c = User::factory()->create();

        $tour = $this->tour($a);

        foreach ([$a, $b, $c] as $user) {
            $tour->interests()->create([
                'user_id' => $user->id,
                'status' => Interest::STATUS_ACCEPTED,
            ]);
        }

        // A paid 300, split three ways: 100 each.
        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $a->id,
            'title' => 'Bus',
            'amount' => 30000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$a->id, $b->id, $c->id]);

        // B paid 100, split three ways: 34, 33, 33 — which is why the
        // shares do not divide evenly.
        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $b->id,
            'title' => 'Lunch',
            'amount' => 10000,
            'currency' => 'BDT',
            'category' => 'food',
            'spent_on' => '2026-12-21',
        ]);
        $expense->saveShares([$a->id, $b->id, $c->id]);

        $balance = ExpenseBalance::fromExpenses(
            TripExpense::query()->with('participants')->get()
        );

        $settlements = $balance->settlements();

        // A is owed, B and C owe. At most two transfers, and the money
        // that moves adds up to what is owed.
        $this->assertLessThanOrEqual(2, count($settlements));

        $total = array_sum(array_column($settlements, 'amount'));

        // What the people who are owed money are owed, in total. The
        // balances are keyed by user id, so the values are summed, not
        // the keys.
        $owed = array_sum(array_map(
            fn (array $entry): int => $entry['net'],
            array_filter(
                $balance->balances(),
                fn (array $entry): bool => $entry['net'] > 0
            ),
        ));

        $this->assertSame($owed, $total);
    }

    public function test_the_balance_of_an_empty_trip_is_zero(): void
    {
        $balance = ExpenseBalance::fromExpenses(
            TripExpense::query()->with('participants')->get()
        );

        $this->assertSame(0, $balance->total());
        $this->assertSame([], $balance->settlements());
        $this->assertSame([], $balance->balances());
    }

    // -----------------------------------------------------------------
    // The page
    // -----------------------------------------------------------------

    public function test_the_expense_page_shows_the_list_and_the_balances(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Hotel',
            'amount' => 100000,
            'currency' => 'BDT',
            'category' => 'accommodation',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id, $member->id]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TripExpenses/Index')
                ->where('tour.slug', $tour->slug)
                ->where('totals.total', 100000)
                ->has('expenses.data', 1)
                ->where('expenses.data.0.title', 'Hotel')
                ->where('expenses.data.0.amount_display', '৳ 1,000.00')
                ->has('balances', 2)
                ->has('settlements', 1)
            );
    }

    public function test_the_page_breaks_the_spending_down_by_category(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        // Food twice, transport once. Food is the larger heading, so it
        // has to come first and carry the larger share.
        foreach ([['Lunch', 'food', 30000], ['Dinner', 'food', 10000], ['Bus', 'transport', 10000]] as [$title, $category, $amount]) {
            $expense = TripExpense::query()->create([
                'tour_plan_id' => $tour->id,
                'user_id' => $owner->id,
                'title' => $title,
                'amount' => $amount,
                'currency' => 'BDT',
                'category' => $category,
                'spent_on' => '2026-12-20',
            ]);
            $expense->saveShares([$owner->id]);
        }

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TripExpenses/Index')
                // Only the two headings with spending on them, and the
                // biggest one first.
                ->has('spending', 2)
                ->where('spending.0.category', 'food')
                ->where('spending.0.total', 40000)
                ->where('spending.0.total_display', '৳ 400.00')
                ->where('spending.0.count', 2)
                ->where('spending.0.percent', 80)
                ->where('spending.1.category', 'transport')
                ->where('spending.1.total', 10000)
                ->where('spending.1.count', 1)
                ->where('spending.1.percent', 20)
            );
    }

    public function test_the_category_breakdown_ignores_the_filters(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        foreach ([['Breakfast', 'food'], ['Bus', 'transport']] as [$title, $category]) {
            $expense = TripExpense::query()->create([
                'tour_plan_id' => $tour->id,
                'user_id' => $owner->id,
                'title' => $title,
                'amount' => 10000,
                'currency' => 'BDT',
                'category' => $category,
                'spent_on' => '2026-12-20',
            ]);
            $expense->saveShares([$owner->id]);
        }

        // Where the money went is a fact about the trip. Filtering the
        // list down to one heading must not rewrite it.
        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses?category=food")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('expenses.data', 1)
                ->has('spending', 2)
            );
    }

    public function test_a_trip_with_no_expenses_has_nothing_to_break_down(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('totals.total', 0)
                ->has('spending', 0)
            );
    }

    public function test_the_expenses_can_be_filtered(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        foreach ([['Breakfast', 'food', '2026-12-20'], ['Bus', 'transport', '2026-12-21']] as [$title, $category, $date]) {
            $expense = TripExpense::query()->create([
                'tour_plan_id' => $tour->id,
                'user_id' => $owner->id,
                'title' => $title,
                'amount' => 10000,
                'currency' => 'BDT',
                'category' => $category,
                'spent_on' => $date,
            ]);
            $expense->saveShares([$owner->id]);
        }

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses?category=food")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('TripExpenses/Index')
                ->has('expenses.data', 1)
                ->where('expenses.data.0.title', 'Breakfast')
                ->where('expenses.data.0.category', 'food')
            );
    }

    // -----------------------------------------------------------------
    // The receipt
    // -----------------------------------------------------------------

    public function test_a_receipt_is_stored_on_the_private_disk(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Bus ticket',
                'amount' => '450',
                'category' => 'transport',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id],
                'receipt' => UploadedFile::fake()->image('ticket.jpg'),
            ])
            ->assertRedirect();

        $expense = TripExpense::query()->firstOrFail();

        $this->assertTrue($expense->hasReceipt());
        Storage::disk('private')->assertExists($expense->receipt_path);
    }

    public function test_a_member_can_download_a_receipt(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Bus ticket',
            'amount' => 45000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
            'receipt_path' => 'trip-receipts/ticket.jpg',
            'receipt_name' => 'ticket.jpg',
        ]);
        Storage::disk('private')->put('trip-receipts/ticket.jpg', 'the-bytes');

        $this->actingAs($member)
            ->get("/tours/{$tour->slug}/expenses/{$expense->id}/receipt")
            ->assertOk();
    }

    public function test_a_stranger_cannot_download_a_receipt(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Bus ticket',
            'amount' => 45000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
            'receipt_path' => 'trip-receipts/ticket.jpg',
            'receipt_name' => 'ticket.jpg',
        ]);
        Storage::disk('private')->put('trip-receipts/ticket.jpg', 'the-bytes');

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/expenses/{$expense->id}/receipt")
            ->assertForbidden();
    }

    public function test_a_receipt_from_another_trip_cannot_be_read(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $other = $this->tour(User::factory()->create());

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $other->id,
            'user_id' => $other->user_id,
            'title' => 'Someone else\'s receipt',
            'amount' => 45000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
            'receipt_path' => 'trip-receipts/ticket.jpg',
            'receipt_name' => 'ticket.jpg',
        ]);
        Storage::disk('private')->put('trip-receipts/ticket.jpg', 'the-bytes');

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses/{$expense->id}/receipt")
            ->assertNotFound();
    }

    // -----------------------------------------------------------------
    // Changing and removing
    // -----------------------------------------------------------------

    public function test_a_member_can_change_an_expense(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Bus',
            'amount' => 45000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id, $member->id]);

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/expenses/{$expense->id}", [
                'title' => 'Bus (corrected)',
                'amount' => '500',
                'category' => 'transport',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id, $member->id],
            ])
            ->assertRedirect();

        $expense->refresh();

        $this->assertSame('Bus (corrected)', $expense->title);
        $this->assertSame(50000, $expense->amount);
        $this->assertSame(50000, $expense->sharedTotal());
    }

    public function test_a_member_can_remove_an_expense(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Mistake',
            'amount' => 10000,
            'currency' => 'BDT',
            'category' => 'food',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id]);

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/expenses/{$expense->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('trip_expenses', ['id' => $expense->id]);
    }

    public function test_removing_an_expense_removes_its_receipt(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Bus ticket',
            'amount' => 10000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
            'receipt_path' => 'trip-receipts/ticket.jpg',
            'receipt_name' => 'ticket.jpg',
        ]);
        $expense->saveShares([$owner->id]);

        Storage::disk('private')->put('trip-receipts/ticket.jpg', 'the-bytes');

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/expenses/{$expense->id}")
            ->assertRedirect();

        // The file must not be left behind on the private disk. A
        // receipt nobody can reach is still a copy of somebody's
        // spending.
        Storage::disk('private')->assertMissing('trip-receipts/ticket.jpg');
    }

    public function test_an_expense_is_in_the_trip_s_own_currency(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $tour->update(['currency' => 'INR']);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Train',
                'amount' => '250.50',
                'category' => 'transport',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id],
            ])
            ->assertRedirect();

        $expense = TripExpense::query()->firstOrFail();

        // The trip's currency, not the default one, and the amount is
        // stored in that currency's minor unit.
        $this->assertSame('INR', $expense->currency);
        $this->assertSame(25050, $expense->amount);
    }

    public function test_an_expense_cannot_be_in_another_currency(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        // The amount arrives in the trip's currency and is converted
        // into minor units by the request. A trip's currency is the
        // only one an expense can be in, so the amount is checked
        // against it rather than against a list.
        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/expenses", [
                'title' => 'Train',
                'amount' => '250.50',
                'category' => 'transport',
                'spent_on' => '2026-12-20',
                'participants' => [$owner->id],
                'currency' => 'EUR',
            ])
            ->assertRedirect();

        $expense = TripExpense::query()->firstOrFail();

        // The browser's currency is ignored — the trip's own currency
        // wins, so a balance can never mix two.
        $this->assertSame('BDT', $expense->currency);
    }

    public function test_a_stranger_cannot_remove_an_expense(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Not theirs',
            'amount' => 10000,
            'currency' => 'BDT',
            'category' => 'food',
            'spent_on' => '2026-12-20',
        ]);

        $this->actingAs($stranger)
            ->delete("/tours/{$tour->slug}/expenses/{$expense->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('trip_expenses', ['id' => $expense->id, 'deleted_at' => null]);
    }

    // -----------------------------------------------------------------
    // The export
    // -----------------------------------------------------------------

    public function test_the_export_is_a_spreadsheet_of_the_expenses(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Hotel, two nights',
            'amount' => 100000,
            'currency' => 'BDT',
            'category' => 'accommodation',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id]);

        $response = $this->actingAs($owner)->get("/tours/{$tour->slug}/expenses-export");

        $response->assertOk();

        // The charset is appended by the response, so the header is
        // checked with a pattern rather than an exact match.
        $this->assertStringStartsWith(
            'text/csv',
            (string) $response->headers->get('content-type'),
        );

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Hotel, two nights', $csv);
        $this->assertStringContainsString('1,000.00', $csv);
    }

    public function test_a_stranger_cannot_export_the_expenses(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get("/tours/{$tour->slug}/expenses-export")
            ->assertForbidden();
    }

    // -----------------------------------------------------------------
    // The common fund
    // -----------------------------------------------------------------

    public function test_a_member_can_record_money_into_the_fund(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/contributions", [
                'user_id' => $member->id,
                'amount' => '500.00',
                'method' => 'bkash',
                'paid_on' => '2026-12-20',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('trip_contributions', [
            'tour_plan_id' => $tour->id,
            'user_id' => $member->id,
            // The owner typed it in on the member's behalf, which is how
            // a group book is usually kept.
            'recorded_by_id' => $owner->id,
            'amount' => 50000,
            'method' => 'bkash',
        ]);
    }

    public function test_a_stranger_cannot_record_money_into_the_fund(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post("/tours/{$tour->slug}/contributions", [
                'user_id' => $stranger->id,
                'amount' => '500.00',
                'method' => 'cash',
                'paid_on' => '2026-12-20',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('trip_contributions', 0);
    }

    public function test_somebody_off_the_trip_cannot_be_credited_into_the_fund(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $outsider = User::factory()->create();

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/contributions", [
                'user_id' => $outsider->id,
                'amount' => '500.00',
                'method' => 'cash',
                'paid_on' => '2026-12-20',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('trip_contributions', 0);
    }

    public function test_the_fund_is_what_came_in_less_what_went_out_of_it(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        TripContribution::factory()->from($tour, $owner)->create(['amount' => 100000]);
        TripContribution::factory()->from($tour, $member)->create(['amount' => 100000]);

        // Spent out of the pot, not out of anybody's pocket.
        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Hotel',
            'amount' => 60000,
            'currency' => 'BDT',
            'category' => 'accommodation',
            'spent_on' => '2026-12-20',
            'paid_from_fund' => true,
        ]);
        $expense->saveShares([$owner->id, $member->id]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('fund.collected', 200000)
                ->where('fund.spent_from_fund', 60000)
                ->where('fund.in_hand', 140000)
                ->where('fund.is_overdrawn', false)
                ->has('contributions', 2)
            );
    }

    public function test_an_expense_paid_from_the_fund_leaves_nobody_owed(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        // Both put in the same money, and the pot paid for everything.
        // Nobody should owe anybody a paisa.
        TripContribution::factory()->from($tour, $owner)->create(['amount' => 30000]);
        TripContribution::factory()->from($tour, $member)->create(['amount' => 30000]);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Bus',
            'amount' => 60000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
            'paid_from_fund' => true,
        ]);
        $expense->saveShares([$owner->id, $member->id]);

        $balance = ExpenseBalance::fromExpenses(
            TripExpense::query()->with('participants')->get(),
            'BDT',
            TripContribution::query()->get(),
        );

        $this->assertSame(0, $balance->balances()[$owner->id]['net']);
        $this->assertSame(0, $balance->balances()[$member->id]['net']);
        $this->assertSame([], $balance->settlements());

        // The holder of the pot is not owed for spending the group's own
        // money. That is the whole point of the flag.
        $this->assertSame(0, $balance->balances()[$owner->id]['pocket']);
        $this->assertSame(30000, $balance->balances()[$owner->id]['contributed']);
    }

    public function test_a_contribution_counts_towards_what_somebody_put_in(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        // The member put money into the fund but paid for nothing; the
        // owner paid for everything out of their own pocket.
        TripContribution::factory()->from($tour, $member)->create(['amount' => 50000]);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Dinner',
            'amount' => 40000,
            'currency' => 'BDT',
            'category' => 'food',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id, $member->id]);

        $balance = ExpenseBalance::fromExpenses(
            TripExpense::query()->with('participants')->get(),
            'BDT',
            TripContribution::query()->get(),
        );

        $balances = $balance->balances();

        // Owner: paid 400, owes 200, so is owed 200.
        $this->assertSame(40000, $balances[$owner->id]['pocket']);
        $this->assertSame(20000, $balances[$owner->id]['net']);

        // Member: put 500 into the fund, owes 200, so is owed 300.
        $this->assertSame(50000, $balances[$member->id]['contributed']);
        $this->assertSame(30000, $balances[$member->id]['net']);
    }

    public function test_a_fund_that_has_paid_out_more_than_it_took_in_says_so(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        TripContribution::factory()->from($tour, $owner)->create(['amount' => 10000]);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Boat',
            'amount' => 25000,
            'currency' => 'BDT',
            'category' => 'transport',
            'spent_on' => '2026-12-20',
            'paid_from_fund' => true,
        ]);
        $expense->saveShares([$owner->id]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('fund.in_hand', -15000)
                ->where('fund.is_overdrawn', true)
            );
    }

    public function test_a_trip_with_no_fund_balances_exactly_as_it_did_before(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Lunch',
            'amount' => 20000,
            'currency' => 'BDT',
            'category' => 'food',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id, $member->id]);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('fund.collected', 0)
                ->where('fund.in_hand', 0)
                ->where('totals.total', 20000)
                // The owner is still owed the member's half. The
                // travellers are listed before the owner, so the row
                // that owes comes first.
                ->where('balances.0.user.name', $member->name)
                ->where('balances.0.net', -10000)
                ->where('balances.1.user.name', $owner->name)
                ->where('balances.1.net', 10000)
                ->has('settlements', 1)
            );
    }

    public function test_a_member_can_correct_and_remove_a_contribution(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $contribution = TripContribution::factory()->from($tour, $owner)->create(['amount' => 10000]);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/contributions/{$contribution->id}", [
                'user_id' => $owner->id,
                'amount' => '250.00',
                'method' => 'cash',
                'paid_on' => '2026-12-21',
            ])
            ->assertRedirect();

        $this->assertSame(25000, (int) $contribution->fresh()->amount);

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/contributions/{$contribution->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('trip_contributions', ['id' => $contribution->id]);
    }

    public function test_a_contribution_from_another_trip_cannot_be_touched(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $other = $this->tour(User::factory()->create());
        $contribution = TripContribution::factory()->from($other, $other->user)->create();

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/contributions/{$contribution->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('trip_contributions', [
            'id' => $contribution->id,
            'deleted_at' => null,
        ]);
    }

    public function test_the_export_records_the_fund_beside_the_spending(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        TripContribution::factory()->from($tour, $owner)->create([
            'amount' => 50000,
            'method' => 'bkash',
        ]);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Hotel',
            'amount' => 30000,
            'currency' => 'BDT',
            'category' => 'accommodation',
            'spent_on' => '2026-12-20',
            'paid_from_fund' => true,
        ]);
        $expense->saveShares([$owner->id]);

        $csv = $this->actingAs($owner)
            ->get("/tours/{$tour->slug}/expenses-export")
            ->streamedContent();

        $this->assertStringContainsString('Group fund', $csv);
        $this->assertStringContainsString('Money into the fund', $csv);
        $this->assertStringContainsString('bkash', $csv);
        $this->assertStringContainsString('500.00', $csv);
    }

    public function test_an_expense_carries_an_amount_a_form_field_can_hold(): void
    {
        // `amount_display` is for reading — it carries a symbol and
        // thousands separators, and a number input refuses it, which
        // blanks the field the moment somebody edits the expense.
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $expense = TripExpense::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $owner->id,
            'title' => 'Guest house',
            'amount' => 100000,
            'currency' => 'BDT',
            'category' => 'accommodation',
            'spent_on' => '2026-12-20',
        ]);
        $expense->saveShares([$owner->id]);

        $row = $expense->toListArray();

        $this->assertSame('৳ 1,000.00', $row['amount_display']);
        $this->assertSame(1000.0, $row['amount_value']);
    }

    public function test_a_contribution_carries_an_amount_a_form_field_can_hold(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $contribution = TripContribution::factory()
            ->from($tour, $owner)
            ->create(['amount' => 250050]);

        $row = $contribution->toListArray();

        $this->assertSame('৳ 2,500.50', $row['amount_display']);
        $this->assertSame(2500.5, $row['amount_value']);
    }
}
