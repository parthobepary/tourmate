<?php

namespace App\Models;

use App\Actions\KeepImage;
use App\Support\ImageUrl;
use App\Support\Money;
use Database\Factories\TourPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'title',
    'slug',
    'destination',
    'departure_from',
    'description',
    'cover_image',
    'start_date',
    'end_date',
    'budget_min',
    'budget_max',
    'currency',
    'max_members',
    'status',
    'completed_at',
    'visibility',
    'trip_type',
])]
class TourPlan extends Model
{
    /** @use HasFactory<TourPlanFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The states a trip can be in. `open` takes applicants, `closed` is full
     * or the planner stopped taking people, `done` means the trip has run.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_CLOSED,
        self::STATUS_DONE,
    ];

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_DONE = 'done';

    /**
     * Who may find a trip.
     *
     * A trip posted in the open is in the browse list and on the
     * planner's profile. A `listed` trip has a link but is not in
     * either — the planner wants a small group and knows who they are
     * asking, but they are not advertising it to everybody.
     *
     * @var list<string>
     */
    public const VISIBILITIES = [
        self::VISIBILITY_PUBLIC,
        self::VISIBILITY_LISTED,
    ];

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_LISTED = 'listed';

    /**
     * The kinds of trip. These are how a traveller says what they are
     * looking for without writing a paragraph about it.
     *
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_ADVENTURE,
        self::TYPE_BEACH,
        self::TYPE_HILL,
        self::TYPE_CULTURE,
        self::TYPE_NATURE,
        self::TYPE_CITY,
        self::TYPE_PHOTO,
        self::TYPE_ROADTRIP,
        self::TYPE_SPIRITUAL,
    ];

    public const TYPE_ADVENTURE = 'adventure';

    public const TYPE_BEACH = 'beach';

    public const TYPE_HILL = 'hill';

    public const TYPE_CULTURE = 'culture';

    public const TYPE_NATURE = 'nature';

    public const TYPE_CITY = 'city';

    public const TYPE_PHOTO = 'photo';

    public const TYPE_ROADTRIP = 'roadtrip';

    public const TYPE_SPIRITUAL = 'spiritual';

    /**
     * The readable names for the trip types.
     *
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_ADVENTURE => 'Adventure',
            self::TYPE_BEACH => 'Beach',
            self::TYPE_HILL => 'Hill and trekking',
            self::TYPE_CULTURE => 'Culture and history',
            self::TYPE_NATURE => 'Nature and wildlife',
            self::TYPE_CITY => 'City break',
            self::TYPE_PHOTO => 'Photography trip',
            self::TYPE_ROADTRIP => 'Road trip',
            self::TYPE_SPIRITUAL => 'Spiritual and pilgrimage',
        ];
    }

    /**
     * The columns a trip card needs. The card never shows the description,
     * and it is the one long text column on the table.
     *
     * @var list<string>
     */
    public const CARD_COLUMNS = [
        'id', 'user_id', 'title', 'slug', 'destination', 'cover_image',
        'start_date', 'end_date', 'budget_min', 'budget_max',
        'max_members', 'status', 'visibility', 'trip_type',
    ];

    /**
     * @var list<string>
     */
    protected $appends = ['cover_url', 'seats_left'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget_min' => 'integer',
            'budget_max' => 'integer',
            'currency' => 'string',
            'max_members' => 'integer',
            'completed_at' => 'datetime',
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
     * @return HasMany<Interest, $this>
     */
    public function interests(): HasMany
    {
        return $this->hasMany(Interest::class);
    }

    /**
     * @return HasMany<Interest, $this>
     */
    public function acceptedInterests(): HasMany
    {
        return $this->hasMany(Interest::class)
            ->where('status', Interest::STATUS_ACCEPTED);
    }

    /**
     * The travellers who were accepted onto this trip.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'interests')
            ->wherePivot('status', Interest::STATUS_ACCEPTED)
            ->withPivot('message', 'responded_at');
    }

    /**
     * The photos in the trip's gallery.
     *
     * @return HasMany<TourPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(TourPhoto::class)->orderBy('position');
    }

    /**
     * The things the group has to pack and arrange.
     *
     * @return HasMany<TourChecklistItem, $this>
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(TourChecklistItem::class)->orderBy('position');
    }

    /**
     * The day-by-day plan.
     *
     * @return HasMany<TourItineraryDay, $this>
     */
    public function itineraryDays(): HasMany
    {
        return $this->hasMany(TourItineraryDay::class)->orderBy('day_number');
    }

    /**
     * The places the group will see.
     *
     * @return HasMany<TourPlace, $this>
     */
    public function places(): HasMany
    {
        return $this->hasMany(TourPlace::class)->orderBy('position');
    }

    /**
     * The places the group is considering staying at.
     *
     * A shortlist is **not** a booking. Nothing here reserves a room,
     * and the trip page says so.
     *
     * @return HasMany<TourAccommodation, $this>
     */
    public function accommodations(): HasMany
    {
        return $this->hasMany(TourAccommodation::class)->orderBy('position');
    }

    /**
     * Who is doing what.
     *
     * @return HasMany<TourTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(TourTask::class)->orderBy('position');
    }

    /**
     * The places on the map, and the stops on the plan, that have a
     * position to draw.
     *
     * A place somebody typed has no coordinates, so it is simply left
     * off the map rather than being given a made-up pin. The map is
     * built from these two lists in the browser, so both are needed.
     *
     * @return HasMany<TourPlace, $this>
     */
    public function mappedPlaces(): HasMany
    {
        return $this->hasMany(TourPlace::class)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('position');
    }

    /**
     * The stops on the day-by-day plan that have a position to draw.
     *
     * A stop belongs to a day of the plan, and a day belongs to the
     * trip, so this reaches the stops through the days rather than
     * directly.
     *
     * @return HasManyThrough<ItineraryStop, TourItineraryDay, $this>
     */
    public function mappedStops(): HasManyThrough
    {
        return $this->hasManyThrough(
            ItineraryStop::class,
            TourItineraryDay::class,
            'tour_plan_id',
            'tour_itinerary_day_id',
        )
            ->whereNotNull('itinerary_stops.latitude')
            ->whereNotNull('itinerary_stops.longitude')
            ->orderBy('itinerary_stops.position');
    }

    /**
     * The money the trip has spent.
     *
     * @return HasMany<TripExpense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(TripExpense::class);
    }

    /**
     * The money the group has put into the trip's common fund.
     *
     * Kept apart from the expenses on purpose: one is cash coming in,
     * the other is cash going out, and a single total of the two would
     * mean nothing.
     *
     * @return HasMany<TripContribution, $this>
     */
    public function contributions(): HasMany
    {
        return $this->hasMany(TripContribution::class);
    }

    /**
     * Who travelled on this trip, once it was closed off.
     *
     * @return HasMany<TripCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(TripCompletion::class);
    }

    /**
     * Whether the trip has been closed off.
     */
    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Whether the trip has set off yet.
     *
     * A trip cannot be finished before it has started. Without this a
     * planner could close off a trip the week before it leaves and hand
     * everybody a completion they have not earned.
     */
    public function hasStarted(): bool
    {
        return $this->start_date !== null && $this->start_date->startOfDay()->lte(today());
    }

    /**
     * Whether this person may close the trip off.
     *
     * Only the people who planned it, and only once it has started, and
     * only while it is still open — closing a finished trip again would
     * rewrite who was said to have travelled.
     */
    public function canBeCompletedBy(User $user): bool
    {
        return $this->isPlannedBy($user)
            && $this->hasStarted()
            && ! $this->isComplete();
    }

    /**
     * Everybody on the trip: the owner, the co-planners and the
     * travellers who were accepted.
     *
     * This is the list a planner ticks when closing the trip off, and it
     * is the list the trust figure is measured against.
     *
     * The accepted travellers may be handed in. The trip page has
     * already read the interests to work out its seats and its pending
     * count, and reading the same rows again for this would be a second
     * query for an answer the page is holding — which `TourPlanTest`
     * pins.
     *
     * @param  Collection<int, User>|null  $members  Travellers already read.
     * @return Collection<int, User>
     */
    public function everyone(?Collection $members = null): Collection
    {
        // plannerUsers() prepends the owner and reads the loaded
        // relation when there is one.
        return ($members ?? $this->members()->get())
            ->merge($this->plannerUsers())
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * The questions put to the group.
     *
     * @return HasMany<TourPoll, $this>
     */
    public function polls(): HasMany
    {
        return $this->hasMany(TourPoll::class)->latest('created_at');
    }

    /**
     * The documents in this trip's vault.
     *
     * @return HasMany<TripDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(TripDocument::class)->latest('created_at');
    }

    /**
     * The offline bundles made for this trip.
     *
     * @return HasMany<TripOfflineBundle, $this>
     */
    public function offlineBundles(): HasMany
    {
        return $this->hasMany(TripOfflineBundle::class);
    }

    /**
     * The places somebody on this trip is sharing their location from.
     *
     * @return HasMany<LocationShare, $this>
     */
    public function locationShares(): HasMany
    {
        return $this->hasMany(LocationShare::class);
    }

    /**
     * The safety check-ins on this trip.
     *
     * @return HasMany<SafetyCheckin, $this>
     */
    public function safetyCheckins(): HasMany
    {
        return $this->hasMany(SafetyCheckin::class)->latest('created_at');
    }

    /**
     * The help alerts on this trip.
     *
     * @return HasMany<SosAlert, $this>
     */
    public function sosAlerts(): HasMany
    {
        return $this->hasMany(SosAlert::class)->latest('created_at');
    }

    /**
     * What the group thinks the trip will cost, per budget heading.
     *
     * The estimates are kept apart from the expenses on purpose, so the
     * budget page can compare the two without one overwriting the other.
     *
     * @return HasMany<BudgetEstimate, $this>
     */
    public function budgetEstimates(): HasMany
    {
        return $this->hasMany(BudgetEstimate::class);
    }

    /**
     * The travel posts about this trip.
     *
     * @return HasMany<TravelPost, $this>
     */
    public function travelPosts(): HasMany
    {
        return $this->hasMany(TravelPost::class);
    }

    /**
     * The remarks and suggestions on the trip's plan.
     *
     * @return HasMany<ItineraryComment, $this>
     */
    public function itineraryComments(): HasMany
    {
        return $this->hasMany(ItineraryComment::class);
    }

    /**
     * The people who planned this trip together.
     *
     * The owner is not on this pivot — they are on the trip itself — so
     * "who can edit this" is answered by `isPlannedBy()` rather than by
     * querying the pivot.
     *
     * @return BelongsToMany<User, $this>
     */
    public function planners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'trip_planners')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Whether this person helped plan the trip. The owner always did.
     */
    public function isPlannedBy(User $user): bool
    {
        return $this->user_id === $user->id
            || $this->planners()->where('users.id', $user->id)->exists();
    }

    /**
     * The people who planned the trip, the owner first.
     *
     * The pivot is read from the loaded relation when it is there, so a
     * page that has already loaded the planners does not ask again.
     *
     * @return Collection<int, User>
     */
    public function plannerUsers(): Collection
    {
        $planners = $this->relationLoaded('planners')
            ? $this->planners
            : $this->planners()->get();

        return $planners->prepend($this->user);
    }

    /**
     * How many seats are still free. A trip with no limit has no count.
     *
     * The accepted count is taken from the loaded `accepted_count`
     * attribute when there is one, so a page that has already read the
     * interests does not read them again.
     */
    public function seatsRemaining(): int
    {
        $taken = array_key_exists('accepted_count', $this->attributes)
            ? (int) $this->accepted_count
            : $this->acceptedInterests()->count();

        return max(0, $this->max_members - $taken);
    }

    /**
     * Whether the trip has room for one more traveller.
     */
    public function hasRoom(): bool
    {
        return $this->seatsRemaining() > 0;
    }

    /**
     * Whether a given user can apply to this trip.
     */
    public function canBeAppliedToBy(User $user): bool
    {
        // Neither the owner nor a co-planner can apply — they are going
        // regardless.
        if ($this->isPlannedBy($user)) {
            return false;
        }

        if ($this->status !== self::STATUS_OPEN) {
            return false;
        }

        if (! $this->hasRoom()) {
            return false;
        }

        // The interests are read from the loaded relation when there is
        // one, so a page that has already read them does not read again.
        if ($this->relationLoaded('interests')) {
            return ! $this->interests->contains('user_id', $user->id);
        }

        return ! $this->interests()->where('user_id', $user->id)->exists();
    }

    /**
     * Public URL of the cover image, or null when there isn't one.
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->cover_image
            ? ImageUrl::for($this->cover_image)
            : null);
    }

    /**
     * Only trips that are open and have not departed yet.
     *
     * @param  Builder<TourPlan>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        // start_date is already a date column, so comparing it directly lets
        // SQLite use the index. whereDate() would wrap it in strftime() and
        // turn the index search into a full scan.
        $query->where('status', self::STATUS_OPEN)->where('start_date', '>=', today());
    }

    /**
     * The trips a given person is allowed to find.
     *
     * The rule is applied in the query rather than in PHP, so a trip that
     * should not be seen is never loaded — it cannot leak through a
     * count, a search result, a pagination total or a direct link.
     *
     * @param  Builder<TourPlan>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $user): void
    {
        // A trip nobody may find is not in anybody's list, including the
        // planner's own dashboard — the planner reaches it by its link.
        if ($user === null) {
            $query->where('visibility', self::VISIBILITY_PUBLIC);

            return;
        }

        $query->where(function (Builder $inner) use ($user): void {
            $inner->where('visibility', self::VISIBILITY_PUBLIC);

            // A blocked person's trips do not appear, and the blocked
            // person does not see them either.
            $inner->whereNotIn('user_id', $user->blockedIdsQuery());
            $inner->whereNotIn('user_id', $user->blockerIdsQuery());
        });
    }

    /**
     * Whether this trip may be read by a given person.
     *
     * Every read of a trip — the browse list, a profile, a direct link —
     * goes through here, so a trip that should not be seen cannot be
     * reached by any of them.
     */
    public function isVisibleTo(?User $user): bool
    {
        // The planner and the travellers on the trip may always read it,
        // whatever its visibility.
        if ($user !== null && $this->isPlannedBy($user)) {
            return true;
        }

        if ($user !== null && $this->members()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if ($user !== null && ($user->hasBlocked($this->user_id) || $this->user?->hasBlocked($user->id))) {
            return false;
        }

        return $this->visibility === self::VISIBILITY_PUBLIC;
    }

    /**
     * A trip list: the card columns, the planner loaded, soonest first.
     *
     * @param  Builder<TourPlan>  $query
     */
    #[Scope]
    protected function forListing(Builder $query): void
    {
        $query->select(self::CARD_COLUMNS)
            ->with('user:id,uuid,name,avatar')
            // One grouped count for the whole page, rather than a query per
            // trip, so the card can show the seats left.
            ->withCount([
                'interests as accepted_count' => fn (Builder $query) => $query->where('status', Interest::STATUS_ACCEPTED),
            ])
            ->orderBy('start_date');
    }

    /**
     * The seats left. The listing already knows the accepted count, so it
     * is used rather than counted again.
     */
    protected function seatsLeft(): Attribute
    {
        return Attribute::get(function (): int {
            if (array_key_exists('accepted_count', $this->attributes)) {
                $taken = (int) $this->accepted_count;

                return max(0, (int) $this->max_members - $taken);
            }

            return $this->seatsRemaining();
        });
    }

    /**
     * Build a unique slug from the title. Appends -2, -3 and so on when the
     * title has already been used.
     */
    public static function makeSlug(string $title): string
    {
        $base = Str::slug($title);

        if ($base === '') {
            $base = 'trip';
        }

        // One query for every slug that starts with the base, rather than a
        // query per collision.
        $taken = static::withTrashed()
            ->where('slug', 'like', $base.'%')
            ->pluck('slug')
            ->all();

        $slug = $base;
        $suffix = 1;

        while (in_array($slug, $taken, true)) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    /**
     * The trip's fields as the front end needs them.
     *
     * @return array<string, mixed>
     */
    public function toDetailArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'destination' => $this->destination,
            'departure_from' => $this->departure_from,
            'description' => $this->description,
            'cover_url' => $this->cover_url,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'budget_min' => $this->budget_min,
            'budget_max' => $this->budget_max,
            // One trip has one currency. Every expense on it is in this
            // currency, so the balances add up without a rate.
            'currency' => $this->currency ?: Money::DEFAULT_CURRENCY,
            'max_members' => $this->max_members,
            'status' => $this->status,
            'visibility' => $this->visibility,
            'trip_type' => $this->trip_type,
            'trip_type_label' => $this->trip_type
                ? (self::typeLabels()[$this->trip_type] ?? $this->trip_type)
                : null,
            'seats_left' => $this->seatsRemaining(),
        ];
    }

    /**
     * The trip plus the planner who posted it.
     *
     * @return array<string, mixed>
     */
    public function toShowArray(): array
    {
        $this->loadMissing('user');

        return [
            ...$this->toDetailArray(),
            'planner' => [
                ...$this->user->toSummaryArray(),
                'city' => $this->user->city,
                'bio' => $this->user->bio,
            ],
        ];
    }

    /**
     * The trip's editable sections, for the composer.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function toComposerArray(): array
    {
        return [
            'photos' => $this->photos->map(fn (TourPhoto $photo): array => [
                'id' => $photo->id,
                'url' => $photo->url,
                'position' => $photo->position,
            ])->all(),
            'checklist' => $this->checklistItems->map(fn (TourChecklistItem $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'note' => $item->note,
                'is_done' => $item->is_done,
            ])->all(),
            'itinerary' => $this->itineraryDays->map(fn (TourItineraryDay $day): array => [
                'id' => $day->id,
                'day_number' => $day->day_number,
                'title' => $day->title,
                'description' => $day->description,
                'place' => $day->place,
                'stops' => $day->relationLoaded('stops')
                    ? $day->stops->map(fn (ItineraryStop $stop): array => [
                        'id' => $stop->id,
                        'title' => $stop->title,
                        'place' => $stop->place,
                        'starts_at' => $stop->starts_at,
                        'ends_at' => $stop->ends_at,
                        'duration_minutes' => $stop->duration_minutes,
                        'note' => $stop->note,
                        'estimated_cost' => $stop->estimated_cost,
                        'category' => $stop->category,
                    ])->all()
                    : [],
            ])->all(),
            'budget_estimates' => $this->budgetEstimates->map(fn (BudgetEstimate $estimate): array => [
                'id' => $estimate->id,
                'category' => $estimate->category,
                'estimated_amount' => $estimate->estimated_amount,
                'is_per_person' => $estimate->is_per_person,
                'note' => $estimate->note,
            ])->all(),
            'places' => $this->places->map(fn (TourPlace $place): array => [
                'id' => $place->id,
                'name' => $place->name,
                'note' => $place->note,
                // Whether the place has a position, and whether that
                // position was confirmed. The page shows a place with
                // no position differently from a confirmed one.
                'has_position' => $place->hasPosition(),
                'is_verified' => $place->isVerified(),
            ])->all(),
            'tasks' => $this->tasks->map(fn (TourTask $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'note' => $task->note,
                'assigned_to' => $task->assigned_to,
                'due_date' => $task->due_date?->toDateString(),
                'is_done' => $task->is_done,
            ])->all(),
        ];
    }

    /**
     * Clean up the trip's children when it goes.
     *
     * A soft delete *updates* the row rather than removing it, so the
     * foreign keys never cascade. Every child row and every file on disk
     * has to be cleared by hand.
     */
    protected static function booted(): void
    {
        static::deleting(function (TourPlan $tour): void {
            // Files first, then rows.
            foreach ($tour->photos as $photo) {
                (new KeepImage)->delete($photo->path);
            }

            $tour->photos()->delete();
            $tour->checklistItems()->delete();
            $tour->itineraryDays()->delete();
            $tour->places()->delete();
            $tour->tasks()->delete();
            $tour->planners()->detach();
            $tour->budgetEstimates()->delete();
            $tour->itineraryComments()->delete();

            // The polls, their options and their votes. The options and
            // the votes hang off the poll, so the poll's own delete
            // takes them with it — but the votes are cleared first so a
            // poll without options cannot leave one behind.
            foreach ($tour->polls as $poll) {
                $poll->votes()->delete();
            }

            $tour->polls()->delete();

            // The safety records. A share is the sensitive one — a
            // position that outlived the trip it belonged to would be
            // a position nobody had agreed to keep.
            $tour->locationShares()->each(function (LocationShare $share): void {
                $share->recipients()->detach();
            });

            $tour->locationShares()->delete();
            $tour->safetyCheckins()->delete();

            $tour->sosAlerts()->each(function (SosAlert $alert): void {
                $alert->recipients()->detach();
            });

            $tour->sosAlerts()->delete();
        });
    }
}
