<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A forecast we looked up once and kept.
 *
 * **Nothing here is ever generated.** Every field on this row came from
 * a provider's own answer, and the row carries where that answer came
 * from and when it was fetched. A forecast that is past its expiry is
 * still shown, but it says how old it is.
 */
#[Fillable([
    'destination',
    'for_date',
    'high_c',
    'low_c',
    'rain_chance',
    'condition',
    'summary',
    'provider',
    'source_url',
    'fetched_at',
    'expires_at',
])]
class WeatherReport extends Model
{
    /**
     * How long a forecast stays worth showing.
     *
     * A day-old forecast for *today* is a different thing from a
     * day-old forecast for a day three weeks away, so the age is
     * checked against the day it covers as well as against now.
     */
    public const FRESH_HOURS = 6;

    /**
     * How far ahead a forecast is worth looking up at all. Beyond this
     * the provider has nothing useful to say, so the app says that
     * instead of showing a made-up number.
     */
    public const MAX_DAYS_AHEAD = 16;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'for_date' => 'date',
            'high_c' => 'float',
            'low_c' => 'float',
            'rain_chance' => 'float',
            'fetched_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Whether this forecast is still current.
     */
    public function isFresh(): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return $this->expires_at->isFuture();
    }

    /**
     * Whether this forecast has been left too long to trust.
     */
    public function isStale(): bool
    {
        return ! $this->isFresh();
    }

    /**
     * How the forecast is labelled on the page.
     *
     * The label is about **how old it is**, not about how certain it
     * is. A forecast for next Tuesday is not "stale" — it is simply
     * further away, and the page says which it is.
     */
    public function freshnessLabel(): string
    {
        if ($this->fetched_at === null) {
            return 'Never checked';
        }

        $hours = (int) $this->fetched_at->diffInHours(now());

        if ($hours < 1) {
            return 'Checked less than an hour ago';
        }

        if ($hours === 1) {
            return 'Checked an hour ago';
        }

        if ($hours < 24) {
            return 'Checked '.$hours.' hours ago';
        }

        $days = (int) $this->fetched_at->diffInDays(now());

        if ($days === 1) {
            return 'Checked yesterday';
        }

        return 'Checked '.$days.' days ago';
    }

    /**
     * How far ahead of today this forecast is.
     */
    public function daysAhead(): int
    {
        return (int) today()->diffInDays($this->for_date, false);
    }

    /**
     * The forecast as the page shows it.
     *
     * @return array<string, mixed>
     */
    public function toDisplayArray(): array
    {
        return [
            'destination' => $this->destination,
            'date' => $this->for_date->toDateString(),
            'day_label' => $this->dayLabel(),
            'high_c' => $this->high_c,
            'low_c' => $this->low_c,
            'rain_chance' => $this->rain_chance,
            'condition' => $this->condition,
            'summary' => $this->summary,
            'provider' => $this->provider,
            'source_url' => $this->source_url,
            'fetched_at' => $this->fetched_at?->toIso8601String(),
            'freshness' => $this->freshnessLabel(),
            'is_fresh' => $this->isFresh(),
            'days_ahead' => $this->daysAhead(),
        ];
    }

    /**
     * The day, in words a traveller would use.
     */
    private function dayLabel(): string
    {
        $ahead = $this->daysAhead();

        if ($ahead === 0) {
            return 'Today';
        }

        if ($ahead === 1) {
            return 'Tomorrow';
        }

        if ($ahead > 1 && $ahead < 7) {
            return $this->for_date->format('l');
        }

        return $this->for_date->format('D j M');
    }
}
