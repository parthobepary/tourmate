<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'tour_plan_id',
    'body',
    'destination',
    'traveled_on',
    'visibility',
])]
class TravelPost extends Model
{
    /** @use HasFactory<\Database\Factories\TravelPostFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Who may read a post.
     *
     * `public` is anybody, `followers` is the people who follow the
     * author, `members` is the author and the travellers on the linked
     * trip, and `private` is the author alone.
     *
     * @var list<string>
     */
    public const VISIBILITIES = [
        self::VISIBILITY_PUBLIC,
        self::VISIBILITY_FOLLOWERS,
        self::VISIBILITY_MEMBERS,
        self::VISIBILITY_PRIVATE,
    ];

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_FOLLOWERS = 'followers';

    public const VISIBILITY_MEMBERS = 'members';

    public const VISIBILITY_PRIVATE = 'private';

    /**
     * The columns a feed card needs. The card never shows the whole
     * body — it shows the first lines — so the body is not in the list.
     *
     * @var list<string>
     */
    public const CARD_COLUMNS = [
        'id', 'user_id', 'tour_plan_id', 'destination', 'traveled_on',
        'visibility', 'likes_count', 'comments_count', 'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'traveled_on' => 'date',
            'likes_count' => 'integer',
            'comments_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The photos on the post.
     *
     * @return HasMany<TravelPostPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(TravelPostPhoto::class)->orderBy('position');
    }

    /**
     * The comments on the post, oldest first.
     *
     * @return HasMany<PostComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class)->oldest();
    }

    /**
     * The people who liked the post.
     *
     * @return HasMany<PostLike, $this>
     */
    public function likes(): HasMany
    {
        return $this->hasMany(PostLike::class);
    }

    /**
     * Whether the post is on the reader's own profile — the only
     * visibility the author always satisfies.
     */
    public function isOwn(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }

    /**
     * Whether a given person may read this post.
     *
     * Every read of a post — the feed, a profile, a direct URL, a
     * comment's page, a photo's URL — goes through here, so a post that
     * should not be seen cannot be reached by any of them.
     */
    public function isVisibleTo(?User $user): bool
    {
        // The author always sees their own post, whatever its
        // visibility.
        if ($this->isOwn($user)) {
            return true;
        }

        // A post nobody may read except its author cannot be read by
        // anybody who is not signed in.
        if ($user === null) {
            return $this->visibility === self::VISIBILITY_PUBLIC;
        }

        // A person who has blocked the author, or whom the author has
        // blocked, does not see the post — and the author does not see
        // the blocked person's posts either.
        if ($user->hasBlocked($this->user_id) || $this->author?->hasBlocked($user->id)) {
            return false;
        }

        return match ($this->visibility) {
            self::VISIBILITY_PUBLIC => true,
            self::VISIBILITY_FOLLOWERS => $user->isFollowing($this->user_id),
            self::VISIBILITY_MEMBERS => $this->isMember($user),
            self::VISIBILITY_PRIVATE => false,
            default => false,
        };
    }

    /**
     * Whether the reader is one of the travellers on the linked trip.
     */
    private function isMember(User $user): bool
    {
        $tour = $this->tourPlan;

        if ($tour === null) {
            return false;
        }

        if ($tour->isPlannedBy($user)) {
            return true;
        }

        return $tour->members()->where('users.id', $user->id)->exists();
    }

    /**
     * The post's fields as the front end needs them.
     *
     * @return array<string, mixed>
     */
    public function toCardArray(): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'destination' => $this->destination,
            'traveled_on' => $this->traveled_on?->toDateString(),
            'visibility' => $this->visibility,
            'likes_count' => $this->likes_count,
            'comments_count' => $this->comments_count,
            'created_at' => $this->created_at?->toIso8601String(),
            'author' => $this->author?->toSummaryArray(),
            'trip' => $this->tourPlan === null ? null : [
                'id' => $this->tourPlan->id,
                'title' => $this->tourPlan->title,
                'slug' => $this->tourPlan->slug,
                'destination' => $this->tourPlan->destination,
            ],
            'photos' => $this->relationLoaded('photos')
                ? $this->photos->map(fn (TravelPostPhoto $photo): array => $photo->toListArray())->all()
                : [],
        ];
    }

    /**
     * The post as the page needs it, with everything on it.
     *
     * @return array<string, mixed>
     */
    public function toShowArray(): array
    {
        return [
            ...$this->toCardArray(),
            'can_edit' => false,
        ];
    }

    /**
     * Only the posts a given person is allowed to read.
     *
     * The rule is applied in the query rather than in PHP, so a post
     * that should not be seen is never even loaded — it cannot leak
     * through a count, a search result or a direct link.
     *
     * @param  Builder<TravelPost>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $user): void
    {
        // A post nobody may read except its author cannot be read by
        // anybody who is not signed in.
        if ($user === null) {
            $query->where('visibility', self::VISIBILITY_PUBLIC);

            return;
        }

        $query->where(function (Builder $inner) use ($user): void {
            $inner->where('user_id', $user->id);

            $inner->orWhere(function (Builder $public) use ($user): void {
                $public->where('visibility', self::VISIBILITY_PUBLIC);

                // A blocked person's posts do not appear, and the
                // blocked person does not see the posts either.
                $public->whereNotIn('user_id', $user->blockedIdsQuery());
                $public->whereNotIn('user_id', $user->blockerIdsQuery());
            });

            $inner->orWhere(function (Builder $followers) use ($user): void {
                $followers->where('visibility', self::VISIBILITY_FOLLOWERS)
                    ->whereIn('user_id', $user->followingIdsQuery());
            });

            $inner->orWhere(function (Builder $members) use ($user): void {
                $members->where('visibility', self::VISIBILITY_MEMBERS)
                    ->where(function (Builder $trip) use ($user): void {
                        // The author is the planner, so the trip's own
                        // planners and travellers can read it.
                        $trip->whereIn('tour_plan_id', $user->readableTripIds());
                    });
            });
        });
    }

    /**
     * A feed: the posts a given person may read, newest first.
     *
     * @param  Builder<TravelPost>  $query
     */
    #[Scope]
    protected function forFeed(Builder $query, ?User $user): void
    {
        $query->visibleTo($user)
            ->with([
                'author:id,uuid,name,avatar',
                'tourPlan:id,title,slug,destination',
            ])
            ->withCount([
                'photos as photo_count',
                'likes as likes_mine' => fn (Builder $query) => $query->where('user_id', $user?->id),
            ])
            ->orderByDesc('created_at');
    }

}
