<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The property — the hotel, the resort, the homestay.
 *
 * A provider is kept apart from an ordinary traveller on purpose. A
 * traveller may look at properties and shortlist them; a provider may
 * edit **their own** listing and nothing else. The two sets of rights
 * live in different places — {@see \App\Policies\AccommodationProviderPolicy}
 * for the account and {@see \App\Policies\AccommodationListingPolicy} for
 * the listing — so that one never inherits the other.
 *
 * **Nothing here is invented.** The coordinates are nullable, the price
 * is only ever shown when it has been verified, and the page says how
 * old the provider's details are rather than passing a stale phone
 * number off as current.
 */
#[Fillable([
    'name',
    'slug',
    'website',
    'phone',
    'logo_url',
    'address',
    'locality',
    'destination',
    'latitude',
    'longitude',
    'is_verified',
    'verified_at',
    'last_verified_at',
    'user_id',
])]
class AccommodationProvider extends Model
{
    /** @use HasFactory<\Database\Factories\AccommodationProviderFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'last_verified_at' => 'datetime',
        ];
    }

    /**
     * The listings this provider owns.
     *
     * The column is `accommodation_provider_id`, not the
     * `accommodation_provider_id` Laravel would infer, so it is named
     * explicitly.
     *
     * @return HasMany<AccommodationListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(AccommodationListing::class, 'accommodation_provider_id');
    }

    /**
     * The provider's own account, when they manage their listing
     * themselves.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Whether the provider has a place we can put on a map.
     */
    public function hasPosition(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Whether the provider's details have been checked by a moderator.
     */
    public function isVerified(): bool
    {
        return $this->is_verified;
    }

    /**
     * How the provider's details are labelled on the page.
     *
     * The label is about **how old they are**, not about how certain
     * they are.
     */
    public function freshnessLabel(): string
    {
        if ($this->last_verified_at === null) {
            return 'Never checked';
        }

        $days = (int) $this->last_verified_at->diffInDays(now());

        if ($days < 1) {
            return 'Checked today';
        }

        if ($days === 1) {
            return 'Checked yesterday';
        }

        if ($days < 30) {
            return 'Checked '.$days.' days ago';
        }

        $months = (int) $days / 30;

        return 'Checked '.(int) $months.' month'.($months < 2 ? '' : 's').' ago';
    }

    /**
     * The provider as the listing card shows it.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'website' => $this->website,
            'phone' => $this->phone,
            'logo_url' => $this->logo_url,
            'is_verified' => $this->isVerified(),
            'freshness' => $this->freshnessLabel(),
            'last_verified_at' => $this->last_verified_at?->toDateString(),
        ];
    }
}
