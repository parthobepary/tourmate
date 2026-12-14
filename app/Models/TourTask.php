<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tour_plan_id',
    'title',
    'note',
    'assigned_to',
    'due_date',
    'is_done',
    'position',
])]
class TourTask extends Model
{
    /** @use HasFactory<\Database\Factories\TourTaskFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_to' => 'integer',
            'due_date' => 'date',
            'is_done' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The person doing this job.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'note' => $this->note,
            'assigned_to' => $this->assigned_to,
            'assignee' => $this->assignee?->toSummaryArray(),
            'due_date' => $this->due_date?->toDateString(),
            'is_done' => $this->is_done,
            'position' => $this->position,
        ];
    }
}
