<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The record of what a traveller has cached on their own device.
 *
 * The app does not cache anything by itself — the **client** holds the
 * offline copy, in its own storage, on the traveller's own phone. This
 * row is the server's note of that: when the client last said it had a
 * bundle, which revision it was, and when the bundle goes stale.
 *
 * **It exists so the stale state can be shown honestly.** A traveller
 * offline in a hill town needs to know whether the plan in front of them
 * is today's plan or last week's, and the server cannot ask the client
 * while the client is offline. So the client tells the server, and the
 * server keeps the answer until the client comes back.
 */
#[Fillable([
    'tour_plan_id',
    'user_id',
    'revision',
    'synced_at',
    'expires_at',
])]
class TripOfflineBundle extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'synced_at' => 'datetime',
            'expires_at' => 'datetime',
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
     * The traveller who holds the bundle.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether the bundle has gone stale.
     *
     * A bundle with no expiry is not stale — it is simply not there.
     * A bundle whose expiry has passed is stale, and the page says so.
     */
    public function isStale(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * How long ago the bundle was synced.
     *
     * The wording is written out rather than taken from a formatter, so
     * it reads the same on every device and does not change with the
     * locale.
     */
    public function syncedAtLabel(): string
    {
        if ($this->synced_at === null) {
            return 'Never synced';
        }

        $minutes = (int) $this->synced_at->diffInMinutes(now());

        if ($minutes < 1) {
            return 'Synced just now';
        }

        if ($minutes === 1) {
            return 'Synced a minute ago';
        }

        if ($minutes < 60) {
            return 'Synced '.$minutes.' minutes ago';
        }

        $hours = (int) $this->synced_at->diffInHours(now());

        if ($hours === 1) {
            return 'Synced an hour ago';
        }

        if ($hours < 24) {
            return 'Synced '.$hours.' hours ago';
        }

        $days = (int) $this->synced_at->diffInDays(now());

        if ($days === 1) {
            return 'Synced yesterday';
        }

        return 'Synced '.$days.' days ago';
    }

    /**
     * The bundle as the page shows it.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'revision' => $this->revision,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'synced_at_display' => $this->syncedAtLabel(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'is_stale' => $this->isStale(),
        ];
    }
}
