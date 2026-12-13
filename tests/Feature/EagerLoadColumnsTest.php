<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Eager-loading a model with an explicit column list puts those names
 * straight into the SELECT. An accessor such as `initials` is not a
 * column, so naming it there breaks the query.
 *
 * SQLite does not catch this. It reads a double-quoted name as a string
 * literal rather than a column reference, so the query goes through and
 * quietly returns the word "initials" as a value. MySQL rejects it
 * outright. These tests therefore check the column list the application
 * actually builds, rather than trusting the query to fail.
 */
class EagerLoadColumnsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every accessor on a model is a computed value, never a database
     * column, so it must never appear in an eager-load column list.
     */
    public function test_accessors_are_not_database_columns(): void
    {
        $this->assertFalse(
            Schema::hasColumn('users', 'initials'),
            '`initials` is computed, not a column, so it cannot be selected.',
        );

        $this->assertFalse(
            Schema::hasColumn('users', 'avatar_url'),
            '`avatar_url` is computed, not a column, so it cannot be selected.',
        );
    }

    public function test_the_applicant_list_selects_only_real_columns(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create(['name' => 'Nabila Rahman']);
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $columns = $this->selectedUserColumns(function () use ($planner, $tour) {
            $this->actingAs($planner)
                ->get("/tours/{$tour->slug}/interests")
                ->assertOk();
        });

        $this->assertNotEmpty($columns, 'The applicant list did not load any user.');

        foreach ($columns as $column) {
            if ($column === '*') {
                continue;
            }

            $this->assertTrue(
                Schema::hasColumn('users', $column),
                "`{$column}` is not a column of users, so selecting it breaks the query.",
            );
        }
    }

    public function test_the_dashboard_selects_only_real_columns(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $columns = $this->selectedUserColumns(function () use ($planner, $tour) {
            $this->actingAs($planner)
                ->get('/dashboard')
                ->assertOk();
        });

        $this->assertNotEmpty($columns, 'The dashboard did not load any user.');

        foreach ($columns as $column) {
            if ($column === '*') {
                continue;
            }

            $this->assertTrue(
                Schema::hasColumn('users', $column),
                "`{$column}` is not a column of users, so selecting it breaks the query.",
            );
        }
    }

    public function test_the_applicant_list_returns_the_computed_initials(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create(['name' => 'Nabila Rahman']);
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        Interest::factory()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $traveller->id,
        ]);

        $this->actingAs($planner)
            ->get("/tours/{$tour->slug}/interests")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('interests.0.applicant.initials', 'NR'));
    }

    /**
     * Run the given callback and collect the column names of every
     * SELECT the application makes against the users table.
     *
     * @return list<string>
     */
    private function selectedUserColumns(callable $callback): array
    {
        $columns = [];

        DB::listen(function ($query) use (&$columns) {
            if (! str_contains($query->sql, 'from "users"')) {
                return;
            }

            if (preg_match('/select (.+?) from "users"/', $query->sql, $matches)) {
                $columns = array_merge($columns, array_map(
                    fn (string $column): string => trim($column, '" `'),
                    explode(',', $matches[1]),
                ));
            }
        });

        $callback();

        return $columns;
    }
}
