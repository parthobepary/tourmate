<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Did you get there?"
 *
 * A check-in is somebody saying they are safe. There are three
 * answers, and the middle one is the point: a traveller can say they
 * need help without saying they are in danger.
 *
 * @property int $id
 * @property int $tour_plan_id
 * @property int $user_id
 * @property string $status
 * @property string|null $note
 * @property float|null $latitude
 * @property float|null $longitude
 */
#[Fillable(['tour_plan_id', 'user_id', 'status', 'note', 'latitude', 'longitude'])]
class SafetyCheckin extends Model
{
    use HasFactory;

    /**
     * Everything is fine.
     */
    public const STATUS_SAFE = 'safe';

    /**
     * Something is wrong, but it is not an emergency.
     */
    public const STATUS_PROBLEM = 'problem';

    /**
     * I need help.
     */
    public const STATUS_HELP = 'help';

    /**
     * The answers a traveller may give.
     */
    public const STATUSES = [
        self::STATUS_SAFE,
        self::STATUS_PROBLEM,
        self::STATUS_HELP,
    ];

    /**
     * What each answer says, in the traveller's own words.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_SAFE => 'I am safe',
            self::STATUS_PROBLEM => 'I have a problem',
            self::STATUS_HELP => 'I need help',
        ];
    }

    /**
     * The trip the check-in is about.
     *
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * Who checked in.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The check-ins of one trip, newest first.
     *
     * @param  Builder<SafetyCheckin>  $query
     */
    #[Scope]
    protected function forTrip(Builder $query, int $tourPlanId): void
    {
        $query->where('tour_plan_id', $tourPlanId)
            ->orderByDesc('created_at');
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
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * The check-in, as the trip page shows it.
     *
     * **The position is not here.** A check-in says "I am safe"; where
     * the person was standing is their business and is not part of
     * the record everybody sees.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'person' => $this->user?->toSummaryArray(),
            'status' => $this->status,
            'status_label' => self::statusLabels()[$this->status] ?? $this->status,
            'note' => $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
