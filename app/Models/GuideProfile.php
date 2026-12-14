<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A local guide.
 *
 * **The rules this model exists to keep:**
 *
 * - **The app never certifies a person.** There is no "verified guide"
 *   badge, because the app does not run background checks and does not
 *   verify identity. What a moderator approves is **the listing** — the
 *   guide's own description of their own work — not the person. The
 *   profile says what the guide says about themselves, and says so.
 * - **Contact details are protected.** A traveller cannot read a
 *   guide's phone number, email or WhatsApp until a booking request has
 *   been **accepted**. Before that, the guide's contact details never
 *   leave the server, so the page cannot be scraped for phone numbers.
 * - **A rate is shown only when a moderator has checked it**, exactly
 *   as an accommodation listing's price is.
 * - **An unapproved guide never reaches a traveller.** It is visible to
 *   a moderator and to the guide who owns it, and to nobody else.
 */
#[Fillable([
    'user_id',
    'name',
    'slug',
    'bio',
    'photo_url',
    'languages',
    'destinations',
    'specialities',
    'years_experience',
    'phone',
    'email',
    'whatsapp',
    'rate_min',
    'rate_max',
    'currency',
    'rate_verified',
    'rate_verified_at',
    'is_approved',
    'approved_by',
    'approved_at',
    'is_active',
    'rating',
    'rating_count',
])]
class GuideProfile extends Model
{
    /** @use HasFactory<\Database\Factories\GuideProfileFactory> */
    use HasFactory;

    /**
     * The languages a guide may say they speak.
     *
     * A fixed list, so the search can filter on them and a crafted
     * URL cannot put a strange string into the query.
     *
     * @var list<string>
     */
    public const LANGUAGES = [
        'bangla',
        'english',
        'hindi',
        'urdu',
        'arabic',
        'chinese',
        'japanese',
        'korean',
        'german',
        'french',
        'spanish',
        'russian',
        'nepali',
    ];

    /**
     * The things a guide may be known for.
     *
     * @var list<string>
     */
    public const SPECIALITIES = [
        'hiking',
        'wildlife',
        'birding',
        'waterfalls',
        'beaches',
        'culture',
        'history',
        'food',
        'photography',
        'cycling',
        'boat',
        'adventure',
        'family',
    ];

    /**
     * @return array<string, string>
     */
    public static function languageLabels(): array
    {
        return [
            'bangla' => 'Bangla',
            'english' => 'English',
            'hindi' => 'Hindi',
            'urdu' => 'Urdu',
            'arabic' => 'Arabic',
            'chinese' => 'Chinese',
            'japanese' => 'Japanese',
            'korean' => 'Korean',
            'german' => 'German',
            'french' => 'French',
            'spanish' => 'Spanish',
            'russian' => 'Russian',
            'nepali' => 'Nepali',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function specialityLabels(): array
    {
        return [
            'hiking' => 'Hiking',
            'wildlife' => 'Wildlife',
            'birding' => 'Birding',
            'waterfalls' => 'Waterfalls',
            'beaches' => 'Beaches',
            'culture' => 'Culture',
            'history' => 'History',
            'food' => 'Food',
            'photography' => 'Photography',
            'cycling' => 'Cycling',
            'boat' => 'Boat trips',
            'adventure' => 'Adventure',
            'family' => 'Family trips',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'languages' => 'array',
            'destinations' => 'array',
            'specialities' => 'array',
            'years_experience' => 'integer',
            'rate_min' => 'integer',
            'rate_max' => 'integer',
            'rate_verified' => 'boolean',
            'rate_verified_at' => 'datetime',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'is_active' => 'boolean',
            'rating' => 'float',
            'rating_count' => 'integer',
        ];
    }

    /**
     * The guide's own account, when they have one.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The services the guide offers.
     *
     * @return HasMany<GuideService, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(GuideService::class)->orderBy('position');
    }

    /**
     * The requests travellers have made to this guide.
     *
     * @return HasMany<GuideBookingRequest, $this>
     */
    public function bookingRequests(): HasMany
    {
        return $this->hasMany(GuideBookingRequest::class);
    }

    /**
     * The reviews of this guide.
     *
     * @return HasMany<GuideReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(GuideReview::class);
    }

    /**
     * The reports made about this guide.
     *
     * @return HasMany<GuideReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(GuideReport::class);
    }

    /**
     * Whether a moderator has approved the listing.
     */
    public function isApproved(): bool
    {
        return $this->is_approved;
    }

    /**
     * Whether the rate may be shown.
     *
     * The same guard the accommodation catalogue uses: **a rate is shown
     * only once it has been checked.** The guide cannot check their
     * own rate.
     */
    public function hasVerifiedRate(): bool
    {
        return $this->rate_verified
            && $this->rate_min !== null
            && $this->rate_max !== null;
    }

    /**
     * The rate range as it should be shown, or nothing.
     *
     * @return array{rate_min: string, rate_max: string}|null
     */
    public function rateRangeDisplay(?string $currency = null): ?array
    {
        if (! $this->hasVerifiedRate()) {
            return null;
        }

        $currency = $currency ?? $this->currency;

        return [
            'rate_min' => Money::display($this->rate_min, $currency),
            'rate_max' => Money::display($this->rate_max, $currency),
        ];
    }

    /**
     * The languages, as a list of labels.
     *
     * @return list<string>
     */
    public function languageList(): array
    {
        $labels = self::languageLabels();

        return collect($this->languages ?? [])
            ->filter(fn (mixed $language): bool => is_string($language))
            ->map(fn (string $language): string => $labels[$language] ?? $language)
            ->values()
            ->all();
    }

    /**
     * The specialities, as a list of labels.
     *
     * @return list<string>
     */
    public function specialityList(): array
    {
        $labels = self::specialityLabels();

        return collect($this->specialities ?? [])
            ->filter(fn (mixed $speciality): bool => is_string($speciality))
            ->map(fn (string $speciality): string => $labels[$speciality] ?? $speciality)
            ->values()
            ->all();
    }

    /**
     * The languages on this profile that the search can filter by.
     *
     * @return Collection<int, string>
     */
    public function languageKeys(): Collection
    {
        return collect($this->languages ?? [])->filter(fn (mixed $language): bool => is_string($language));
    }

    /**
     * The specialities on this profile that the search can filter by.
     *
     * @return Collection<int, string>
     */
    public function specialityKeys(): Collection
    {
        return collect($this->specialities ?? [])->filter(fn (mixed $speciality): bool => is_string($speciality));
    }

    /**
     * The guide as the search card shows it.
     *
     * @return array<string, mixed>
     */
    public function toSearchArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'photo_url' => $this->photo_url,
            'languages' => $this->languageList(),
            'destinations' => $this->destinations ?? [],
            'specialities' => $this->specialityList(),
            'years_experience' => $this->years_experience,
            'rating' => $this->rating,
            'rating_count' => $this->rating_count,
            // The rate is null unless it has been verified.
            'rate' => $this->rateRangeDisplay(),
        ];
    }

    /**
     * The guide as the detail page shows it.
     *
     * The contact details are **not** in here. They are added by the
     * controller only for somebody entitled to see them.
     *
     * @return array<string, mixed>
     */
    public function toDetailArray(): array
    {
        return [
            ...$this->toSearchArray(),
            'bio' => $this->bio,
            'services' => $this->services
                ->map(fn (GuideService $service): array => $service->toArray())
                ->values()
                ->all(),
            'rate_verified' => $this->rate_verified,
            'rate_verified_at' => $this->rate_verified_at?->toDateString(),
            'currency' => $this->currency,
            'is_approved' => $this->isApproved(),
        ];
    }

    /**
     * The guide as their own dashboard shows it.
     *
     * @return array<string, mixed>
     */
    public function toOwnerArray(): array
    {
        return [
            ...$this->toDetailArray(),
            'is_approved' => $this->isApproved(),
            'approved_at' => $this->approved_at?->toDateString(),
            'rate_verified' => $this->rate_verified,
            'rate_verified_at' => $this->rate_verified_at?->toDateString(),
            // The owner's own form edits the raw numbers, not the
            // display strings, so the form is given both.
            'rate_min' => $this->rate_min,
            'rate_max' => $this->rate_max,
            'phone' => $this->phone,
            'email' => $this->email,
            'whatsapp' => $this->whatsapp,
            // The *keys*, so the form can tick the right boxes.
            'language_keys' => $this->languageKeys()->values()->all(),
            'speciality_keys' => $this->specialityKeys()->values()->all(),
        ];
    }
}
