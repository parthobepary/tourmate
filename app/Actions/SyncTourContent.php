<?php

namespace App\Actions;

use App\Models\TourPlan;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Writes the trip's checklist, itinerary, places and tasks.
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

        $this->sync($tour->itineraryDays(), $data['itinerary'] ?? [], [
            'day_number',
            'title',
            'description',
            'place',
        ]);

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
