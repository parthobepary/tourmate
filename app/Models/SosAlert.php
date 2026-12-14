<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Somebody pressed the help button.
 *
 * **This alerts nobody outside the app.** There is no integration
 * with an emergency service, and no page may say otherwise. What this
 * record is: a person asked their own group for help, and this is
 * who they asked.
 *
 * The people who are told are named one by one. The alert itself is
 * kept, so the person who pressed the button can come back and see
 * that it happened and who was told.
 *
 * @property int $id
 * @property int $tour_plan_id
 * @property int $user_id
 * @property string|null $note
 * @property float|null $latitude
 * @property float|null $longitude
 * @property \Illuminate\Support\Carbon|null $resolved_at
 */
#[Fillable([
    'tour_plan_id', 'user_id', 'note', 'latitude', 'longitude', 'resolved_at',
])]
class SosAlert extends Model
{
    use HasFactory;

    /**
     * The trip the alert belongs to.
     *
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * Who asked for help.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The people who were told.
     *
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sos_alert_recipients')
            ->withPivot('acknowledged_at')
            ->withTimestamps();
    }

    /**
     * The dates are dates, and the position is a position.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'resolved_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Whether the alert has been stood down.
     */
    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }

    /**
     * The alert, as the trip page shows it.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'person' => $this->user?->toSummaryArray(),
            'note' => $this->note,
            'is_resolved' => $this->isResolved(),
            'created_at' => $this->created_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'recipients' => $this->recipients->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'acknowledged_at' => $user->pivot->acknowledged_at,
            ])->all(),
        ];
    }
}
