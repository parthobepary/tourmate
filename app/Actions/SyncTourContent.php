<?php

namespace App\Actions;

use App\Models\TourItineraryDay;
use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Writes the trip's checklist, itinerary, places, tasks, stops and budget
 * estimates.
 *
 * The client always sends the complete set, so the rows are replaced
 * rather than merged. A row the client sent back keeps its id, so a
 * ticked item does not lose its place when the trip is saved again.
 */
class SyncTourContent
{
    /**
     * Write the trip's sections.
     *
     * @param  array<string, mixed>  $data
     */
    public function __invoke(TourPlan $tour, array $data): void
    {
        $this->sync($tour->checklistItems(), $data['checklist'] ?? [], [
            'title',
            'note',
        ]);

        $this->syncDays($tour, $data['itinerary'] ?? []);

        $this->sync($tour->places(), $data['places'] ?? [], [
            'name',
            'note',
        ]);

        $this->sync($tour->tasks(), $data['tasks'] ?? [], [
            'title',
            'note',
            'assigned_to',
            'due_date',
        ]);

        $this->syncBudgetEstimates($tour, $data['budget_estimates'] ?? []);
    }

    /**
     * Replace the days, and the stops inside them.
     *
     * The days are written first, because a stop belongs to a day and
     * needs the day's id before it can be created. A day the client
     * dropped takes its stops with it.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncDays(TourPlan $tour, array $rows): void
    {
        $keep = [];

        $existing = $tour->itineraryDays()->get()->keyBy(fn ($model): int|string => $model->getKey());

        foreach (array_values($rows) as $index => $row) {
            $values = [
                'day_number' => $row['day_number'] ?? ($index + 1),
                'title' => $row['title'] ?? null,
                'description' => $row['description'] ?? null,
                'place' => $row['place'] ?? null,
            ];

            $id = $row['id'] ?? null;

            $day = $id !== null ? $existing->get($id) : null;

            if ($day) {
                $day->update($values);
            } else {
                $day = $tour->itineraryDays()->create($values);
            }

            $keep[] = $day->getKey();

            $this->syncStops($day, $row['stops'] ?? []);
        }

        // The days the client dropped are removed, along with their stops.
        $tour->itineraryDays()->whereNotIn('id', $keep)->delete();
    }

    /**
     * Replace the stops of one day.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncStops(TourItineraryDay $day, array $rows): void
    {
        $keep = [];

        $existing = $day->stops()->get()->keyBy(fn ($model): int|string => $model->getKey());

        foreach (array_values($rows) as $index => $row) {
            $values = [
                'title' => $row['title'] ?? null,
                'place' => $row['place'] ?? null,
                'starts_at' => $row['starts_at'] ?? null,
                'ends_at' => $row['ends_at'] ?? null,
                'duration_minutes' => $row['duration_minutes'] ?? null,
                'note' => $row['note'] ?? null,
                'estimated_cost' => $row['estimated_cost'] ?? null,
                'category' => $row['category'] ?? 'other',
                'position' => $index,
            ];

            $id = $row['id'] ?? null;

            $stop = $id !== null ? $existing->get($id) : null;

            if ($stop) {
                $stop->update($values);
            } else {
                $stop = $day->stops()->create($values);
            }

            $keep[] = $stop->getKey();
        }

        $day->stops()->whereNotIn('id', $keep)->delete();
    }

    /**
     * Replace the trip's budget estimates.
     *
     * The estimates are keyed by category — there is one estimate per
     * heading — so a heading the client dropped loses its estimate and a
     * heading it kept is updated rather than duplicated.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncBudgetEstimates(TourPlan $tour, array $rows): void
    {
        $keep = [];

        $existing = $tour->budgetEstimates()->get()->keyBy('category');

        foreach (array_values($rows) as $row) {
            $category = $row['category'] ?? null;

            if ($category === null) {
                continue;
            }

            $values = [
                'estimated_amount' => $row['estimated_amount'] ?? 0,
                'is_per_person' => (bool) ($row['is_per_person'] ?? false),
                'note' => $row['note'] ?? null,
            ];

            $estimate = $existing->get($category);

            if ($estimate) {
                $estimate->update($values);
            } else {
                $estimate = $tour->budgetEstimates()->create([
                    ...$values,
                    'category' => $category,
                ]);
            }

            $keep[] = $estimate->category;
        }

        $tour->budgetEstimates()->whereNotIn('category', $keep)->delete();
    }

    /**
     * Replace the rows of one section.
     *
     * @param  HasMany<\Illuminate\Database\Eloquent\Model, TourPlan>  $relation
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $attributes
     */
    private function sync(HasMany $relation, array $rows, array $attributes): void
    {
        $keep = [];

        // The rows are looked up by id from the ones already loaded, so a
        // long checklist is one query rather than one per row.
        $existing = $relation->get()->keyBy(fn ($model): int|string => $model->getKey());

        foreach (array_values($rows) as $index => $row) {
            $values = [];

            foreach ($attributes as $attribute) {
                $values[$attribute] = $row[$attribute] ?? null;
            }

            $values['position'] = $index;

            $id = $row['id'] ?? null;

            // A row the client sent back is updated rather than
            // recreated, so its id and its state survive the save.
            $model = $id !== null ? $existing->get($id) : null;

            if ($model) {
                $model->update($values);
            } else {
                $model = $relation->create($values);
            }

            $keep[] = $model->getKey();
        }

        // Rows the client dropped are removed.
        $relation->whereNotIn($relation->getRelated()->getKeyName(), $keep)->delete();
    }
}
