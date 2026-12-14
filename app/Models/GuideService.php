<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One thing a guide offers — a boat tour, a walking tour, a day trip.
 *
 * The same rule as the guide's own rate applies to a service's price:
 * **a price is shown only once a moderator has checked it.** A guide
 * cannot check their own.
 */
#[Fillable([
    'guide_profile_id',
    'title',
    'description',
    'duration_minutes',
    'group_size',
    'currency',
    'price_min',
    'price_max',
    'price_verified',
    'price_verified_at',
    'position',
])]
class GuideService extends Model
{
    /** @use HasFactory<\Database\Factories\GuideServiceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'group_size' => 'integer',
            'price_min' => 'integer',
            'price_max' => 'integer',
            'price_verified' => 'boolean',
            'price_verified_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /**
     * The guide who offers this service.
     *
     * @return BelongsTo<GuideProfile, $this>
     */
    public function guide(): BelongsTo
    {
        return $this->belongsTo(GuideProfile::class, 'guide_profile_id');
    }

    /**
     * The requests made about this service.
     *
     * @return HasMany<GuideBookingRequest, $this>
     */
    public function bookingRequests(): HasMany
    {
        return $this->hasMany(GuideBookingRequest::class);
    }

    /**
     * Whether the price may be shown.
     */
    public function hasVerifiedPrice(): bool
    {
        return $this->price_verified
            && $this->price_min !== null
            && $this->price_max !== null;
    }

    /**
     * The price range as it should be shown, or nothing.
     *
     * @return array{price_min: string, price_max: string}|null
     */
    public function priceRangeDisplay(?string $currency = null): ?array
    {
        if (! $this->hasVerifiedPrice()) {
            return null;
        }

        $currency = $currency ?? $this->currency;

        return [
            'price_min' => Money::display($this->price_min, $currency),
            'price_max' => Money::display($this->price_max, $currency),
        ];
    }

    /**
     * The duration as it should be shown, or nothing.
     */
    public function durationLabel(): ?string
    {
        if ($this->duration_minutes === null) {
            return null;
        }

        $hours = intdiv($this->duration_minutes, 60);
        $minutes = $this->duration_minutes % 60;

        if ($hours === 0) {
            return $minutes.' min';
        }

        if ($minutes === 0) {
            return $hours.' hour'.($hours === 1 ? '' : 's');
        }

        return $hours.'h '.$minutes.'m';
    }

    /**
     * The service as the detail page shows it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'duration_minutes' => $this->duration_minutes,
            'duration_label' => $this->durationLabel(),
            'group_size' => $this->group_size,
            'currency' => $this->currency,
            // The price is null unless it has been verified.
            'price' => $this->priceRangeDisplay(),
            'price_verified' => $this->price_verified,
        ];
    }

    /**
     * The service as its owner edits it.
     *
     * @return array<string, mixed>
     */
    public function toOwnerArray(): array
    {
        return [
            ...$this->toArray(),
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'price_verified_at' => $this->price_verified_at?->toDateString(),
        ];
    }
}
