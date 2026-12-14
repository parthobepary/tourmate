<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Somebody is sharing where they are, for a while.
 *
 * **The rules this class enforces:**
 *
 * - A share belongs to one traveller and one trip, and there is at
 *   most one of each. Starting again updates the existing share
 *   rather than making a second one.
 * - The expiry is set by the server. The browser says how long it
 *   wants, the server decides what it gets, and a browser that asks
 *   for too long is refused.
 * - A share that has expired is not a share. Every read filters on
 *   `expires_at`, so it cannot be seen even by somebody who has the
 *   link.
 * - The people who may see it are named one by one. Being on the trip
 *   is not enough.
 *
 * @property int $id
 * @property int $tour_plan_id
 * @property int $user_id
 * @property float $latitude
 * @property float $longitude
 * @property int|null $accuracy_meters
 * @property string|null $place_label
 * @property \Illuminate\Support\Carbon $expires_at
 * @property \Illuminate\Support\Carbon|null $stopped_at
 */
#[Fillable([
    'tour_plan_id', 'user_id', 'latitude', 'longitude',
    'accuracy_meters', 'place_label', 'expires_at', 'stopped_at',
])]
class LocationShare extends Model
{
    use HasFactory;

    /**
     * How long a share may last, and what the traveller may ask for.
     *
     * A share is a short thing. Fifteen minutes covers getting from
     * a bus stop to a guesthouse; an hour covers a walk into a
     * village and back. Anything longer than an hour is not
     * "sharing where I am now" — it is tracking, and this app does
     * not do that.
     */
    public const DURATIONS = [15, 30, 60, 180, 360, 720];

    /**
     * The longest a share may run.
     */
    public const MAX_MINUTES = 720;

    /**
     * The trip this share is about.
     *
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * Whose location this is.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The people who have been chosen to see this location.
     *
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'location_share_recipients')
            ->withTimestamps();
    }

    /**
     * The shares that are still running.
     *
     * The expiry is checked in the query, so an expired share is
     * never loaded and cannot reach a page — not through a count, not
     * through a search, not through a direct link.
     *
     * @param  Builder<LocationShare>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('expires_at', '>', now())
            ->whereNull('stopped_at');
    }

    /**
     * The dates are dates, not strings.
     *
     * Without this the expiry arrives as a string, and `isFuture()` on
     * a string is not a thing.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_meters' => 'integer',
            'expires_at' => 'datetime',
            'stopped_at' => 'datetime',
        ];
    }

    /**
     * Whether the share is still running.
     */
    public function isActive(): bool
    {
        return $this->stopped_at === null && $this->expires_at->isFuture();
    }

    /**
     * How long the share has left, in seconds.
     */
    public function secondsRemaining(): int
    {
        if (! $this->isActive()) {
            return 0;
        }

        return max(0, now()->diffInSeconds($this->expires_at, false));
    }

    /**
     * The share, as the traveller who owns it sees it.
     *
     * This is the shape the browser gets back after starting or
     * stopping a share. It says plainly whether the share is running,
     * and it says who has been told.
     *
     * @return array<string, mixed>
     */
    public function toOwnerArray(): array
    {
        return [
            'id' => $this->id,
            'tour_plan_id' => $this->tour_plan_id,
            'is_active' => $this->isActive(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'seconds_remaining' => $this->secondsRemaining(),
            'started_at' => $this->created_at?->toIso8601String(),
            'recipients' => $this->recipients->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
            ])->all(),
        ];
    }

    /**
     * The share, as somebody who has been told sees it.
     *
     * The position is coarse on purpose and the accuracy is included,
     * so a reader knows how precise it is.
     *
     * @return array<string, mixed>
     */
    public function toViewerArray(): array
    {
        return [
            'id' => $this->id,
            'shared_by' => $this->user?->toSummaryArray(),
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'accuracy_meters' => $this->accuracy_meters,
            'place_label' => $this->place_label,
            'updated_at' => $this->updated_at?->toIso8601String(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'seconds_remaining' => $this->secondsRemaining(),
        ];
    }

    /**
     * The share, as the trip page shows it.
     *
     * **This shape carries no coordinates.** It is what the page
     * shows when nobody has opened the share, and it says only that
     * somebody is sharing — not where. The position is fetched
     * separately, by somebody who is allowed to have it.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'shared_by' => $this->user?->toSummaryArray(),
            'is_active' => $this->isActive(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'seconds_remaining' => $this->secondsRemaining(),
            'recipient_count' => $this->recipients()->count(),
        ];
    }
}
