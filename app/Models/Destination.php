<?php

namespace App\Models;

use App\Support\Districts;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A guide to a place, written by somebody who has been there.
 *
 * Nobody but its author and a moderator sees it until it is approved.
 */
#[Fillable([
    'user_id',
    'contributor_name',
    'contributor_email',
    'name',
    'slug',
    'category',
    'district',
    'upazila',
    'address',
    'map_url',
    'video_url',
    'body',
    'status',
    'review_note',
    'reviewed_by',
    'reviewed_at',
    'is_featured',
])]
class Destination extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED];

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'nature' => 'Nature',
        'beach' => 'Beach and island',
        'hill' => 'Hills',
        'water' => 'River, lake and waterfall',
        'heritage' => 'History and heritage',
        'religious' => 'Religious place',
        'park' => 'Park and picnic',
        'food' => 'Food and market',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'views' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The photos. The first one is the cover.
     *
     * @return HasMany<DestinationPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(DestinationPhoto::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<DestinationSuggestion, $this>
     */
    public function suggestions(): HasMany
    {
        return $this->hasMany(DestinationSuggestion::class);
    }

    /**
     * @return HasMany<DestinationReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(DestinationReview::class);
    }

    /**
     * The people who said they want to go.
     *
     * @return BelongsToMany<User, $this>
     */
    public function interestedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'destination_interests')->withTimestamps();
    }

    /**
     * @param  Builder<Destination>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Everything a card needs, in one trip.
     *
     * @param  Builder<Destination>  $query
     */
    #[Scope]
    protected function forCards(Builder $query): void
    {
        $query->with('photos')->withCount('reviews')->withAvg('reviews', 'rating');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * The id of the YouTube video, when the link is one.
     */
    public function youtubeId(): ?string
    {
        preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/))([\w-]{11})~', (string) $this->video_url, $match);

        return $match[1] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toCardArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'category' => $this->category,
            'category_label' => self::CATEGORIES[$this->category] ?? $this->category,
            'district' => $this->district,
            'district_bn' => Districts::bangla($this->district),
            'excerpt' => Str::limit(trim((string) preg_replace('/\s+/u', ' ', str_replace('#', '', $this->body))), 130),
            'cover_url' => $this->photos->first()?->url,
            'views' => $this->views,
            'rating' => $this->reviews_avg_rating === null ? null : round((float) $this->reviews_avg_rating, 1),
            'reviews_count' => (int) $this->reviews_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDetailArray(): array
    {
        return [
            ...$this->toCardArray(),
            'upazila' => $this->upazila,
            'address' => $this->address,
            'map_url' => $this->map_url,
            'youtube_id' => $this->youtubeId(),
            'body' => $this->body,
            'status' => $this->status,
            'contributor_name' => $this->contributor_name,
            'photos' => $this->photos->map(fn (DestinationPhoto $photo): array => $photo->toListArray())->all(),
        ];
    }

    /**
     * For the person who wrote it, and for a moderator.
     *
     * @return array<string, mixed>
     */
    public function toOwnerArray(): array
    {
        return [
            ...$this->toDetailArray(),
            'video_url' => $this->video_url,
            'review_note' => $this->review_note,
            'is_featured' => $this->is_featured,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
