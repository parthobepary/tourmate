<?php

namespace App\Models;

use App\Support\ImageUrl;
use App\Support\Money;
use Database\Factories\AccommodationListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * One property a traveller could stay at.
 *
 * **The rules this model exists to keep:**
 *
 * - **A price is only ever shown when it has been verified.** The
 *   `price_verified` flag is what the page reads. A price nobody
 *   checked is stored but never displayed, because a made-up price is
 *   worse than no price.
 * - **The app never shows a room, a date or a booking.** It has no way
 *   of knowing which nights are free. The link out goes to the
 *   provider's own booking page, and the page says plainly that
 *   booking there is not a booking here.
 * - **A sponsored listing is labelled as one**, everywhere it appears.
 *   It is never dressed up as an organic result.
 * - **An unapproved listing is invisible to ordinary travellers.** It is
 *   visible to a moderator and to the provider who owns it, and to
 *   nobody else.
 */
#[Fillable([
    'accommodation_provider_id',
    'name',
    'slug',
    'type',
    'address',
    'locality',
    'destination',
    'latitude',
    'longitude',
    'description',
    'amenities',
    'photos',
    'capacity',
    'price_min',
    'price_max',
    'currency',
    'price_verified',
    'price_verified_at',
    'booking_url',
    'is_sponsored',
    'is_approved',
    'approved_by',
    'approved_at',
    'is_active',
    'rating',
    'rating_count',
])]
class AccommodationListing extends Model
{
    /** @use HasFactory<AccommodationListingFactory> */
    use HasFactory;

    /**
     * The kinds of place to stay.
     *
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_HOTEL,
        self::TYPE_RESORT,
        self::TYPE_HOMESTAY,
        self::TYPE_HOSTEL,
        self::TYPE_GUESTHOUSE,
        self::TYPE_APARTMENT,
    ];

    public const TYPE_HOTEL = 'hotel';

    public const TYPE_RESORT = 'resort';

    public const TYPE_HOMESTAY = 'homestay';

    public const TYPE_HOSTEL = 'hostel';

    public const TYPE_GUESTHOUSE = 'guesthouse';

    public const TYPE_APARTMENT = 'apartment';

    /**
     * The amenities a listing may say it has.
     *
     * These are the ones the search filters on, so the list is
     * deliberately short and concrete — "wifi", not "high-speed
     * internet".
     *
     * @var list<string>
     */
    public const AMENITIES = [
        'wifi',
        'breakfast',
        'pool',
        'air_conditioning',
        'parking',
        'airport_shuttle',
        'restaurant',
        'spa',
        'beach_access',
        'family_room',
        'pet_friendly',
    ];

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_HOTEL => 'Hotel',
            self::TYPE_RESORT => 'Resort',
            self::TYPE_HOMESTAY => 'Homestay',
            self::TYPE_HOSTEL => 'Hostel',
            self::TYPE_GUESTHOUSE => 'Guesthouse',
            self::TYPE_APARTMENT => 'Apartment',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function amenityLabels(): array
    {
        return [
            'wifi' => 'Wi-Fi',
            'breakfast' => 'Breakfast',
            'pool' => 'Swimming pool',
            'air_conditioning' => 'Air conditioning',
            'parking' => 'Parking',
            'airport_shuttle' => 'Airport shuttle',
            'restaurant' => 'Restaurant',
            'spa' => 'Spa',
            'beach_access' => 'Beach access',
            'family_room' => 'Family room',
            'pet_friendly' => 'Pet friendly',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'amenities' => 'array',
            'photos' => 'array',
            'capacity' => 'integer',
            'price_min' => 'integer',
            'price_max' => 'integer',
            'price_verified' => 'boolean',
            'price_verified_at' => 'datetime',
            'is_sponsored' => 'boolean',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'is_active' => 'boolean',
            'rating' => 'float',
            'rating_count' => 'integer',
        ];
    }

    /**
     * The property this listing belongs to.
     *
     * @return BelongsTo<AccommodationProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(AccommodationProvider::class, 'accommodation_provider_id');
    }

    /**
     * The trips that have shortlisted this listing.
     *
     * @return HasMany<TourAccommodation, $this>
     */
    public function shortlistEntries(): HasMany
    {
        return $this->hasMany(TourAccommodation::class);
    }

    /**
     * The reports made about this listing.
     *
     * @return HasMany<AccommodationListingReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(AccommodationListingReport::class);
    }

    /**
     * Whether this place can be put on a map.
     */
    public function hasPosition(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Whether the listing has been approved by a moderator.
     */
    public function isApproved(): bool
    {
        return $this->is_approved;
    }

    /**
     * Whether the listing is a paid placement.
     */
    public function isSponsored(): bool
    {
        return $this->is_sponsored;
    }

    /**
     * Whether the price range may be shown.
     *
     * This is the guard the whole phase turns on: **a price is shown
     * only when it has been checked.** The flag is set by a moderator,
     * never by the provider, and the provider cannot un-set it either.
     */
    public function hasVerifiedPrice(): bool
    {
        return $this->price_verified
            && $this->price_min !== null
            && $this->price_max !== null;
    }

    /**
     * Whether the listing can be booked on the provider's own site.
     */
    public function hasBookingLink(): bool
    {
        return filled($this->booking_url);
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
     * The amenities, as a list of labels.
     *
     * @return list<string>
     */
    public function amenityList(): array
    {
        $labels = self::amenityLabels();

        return collect($this->amenities ?? [])
            ->filter(fn (mixed $amenity): bool => is_string($amenity))
            ->map(fn (string $amenity): string => $labels[$amenity] ?? $amenity)
            ->values()
            ->all();
    }

    /**
     * The photos, as URLs.
     *
     * @return list<string>
     */
    public function photoUrls(): array
    {
        return collect($this->photos ?? [])
            ->filter(fn (mixed $photo): bool => is_string($photo) && $photo !== '')
            ->map(fn (string $photo): string => ImageUrl::for($photo))
            ->values()
            ->all();
    }

    /**
     * The listing as the search card shows it.
     *
     * @return array<string, mixed>
     */
    public function toSearchArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'type_label' => self::typeLabels()[$this->type] ?? $this->type,
            'address' => $this->address,
            'locality' => $this->locality,
            'destination' => $this->destination,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'has_position' => $this->hasPosition(),
            'capacity' => $this->capacity,
            'amenities' => $this->amenityList(),
            'rating' => $this->rating,
            'rating_count' => $this->rating_count,
            // A sponsored listing is labelled, so the traveller can see
            // that it is a paid placement.
            'is_sponsored' => $this->isSponsored(),
            // The price is null unless it has been verified.
            'price' => $this->priceRangeDisplay(),
            'provider' => $this->provider?->toListArray(),
            'photo' => $this->photoUrls()[0] ?? null,
        ];
    }

    /**
     * The listing as the detail page shows it.
     *
     * @return array<string, mixed>
     */
    public function toDetailArray(): array
    {
        return [
            ...$this->toSearchArray(),
            'description' => $this->description,
            'photos' => $this->photoUrls(),
            'provider_id' => $this->accommodation_provider_id,
            'booking_url' => $this->booking_url,
            'has_booking_link' => $this->hasBookingLink(),
            'currency' => $this->currency,
            'price_verified' => $this->price_verified,
            'price_verified_at' => $this->price_verified_at?->toDateString(),
            'is_active' => $this->is_active,
            'is_approved' => $this->isApproved(),
        ];
    }

    /**
     * The listing as the comparison table shows it.
     *
     * @return array<string, mixed>
     */
    public function toCompareArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'type_label' => self::typeLabels()[$this->type] ?? $this->type,
            'locality' => $this->locality,
            'capacity' => $this->capacity,
            'amenities' => $this->amenityList(),
            'rating' => $this->rating,
            'rating_count' => $this->rating_count,
            'price' => $this->priceRangeDisplay(),
            'is_sponsored' => $this->isSponsored(),
            'photo' => $this->photoUrls()[0] ?? null,
        ];
    }

    /**
     * The listing as the provider's own dashboard shows it.
     *
     * A provider sees their own listing even before a moderator has
     * approved it, so this shape carries the approval state and the
     * price state.
     *
     * @return array<string, mixed>
     */
    public function toOwnerArray(): array
    {
        return [
            ...$this->toDetailArray(),
            'is_approved' => $this->isApproved(),
            'approved_at' => $this->approved_at?->toDateString(),
            'price_verified' => $this->price_verified,
            'price_verified_at' => $this->price_verified_at?->toDateString(),
            // The provider's own form edits the raw numbers, not the
            // display strings, so the form is given both.
            'price_min' => $this->price_min,
            'price_max' => $this->price_max,
            'booking_url' => $this->booking_url,
            // The amenity *keys*, so the form can tick the right boxes.
            'amenity_keys' => $this->amenityKeys()->values()->all(),
        ];
    }

    /**
     * The amenities on this listing that the search can filter by.
     *
     * @return Collection<int, string>
     */
    public function amenityKeys(): Collection
    {
        return collect($this->amenities ?? [])->filter(fn (mixed $amenity): bool => is_string($amenity));
    }
}
