<?php

namespace App\Models;

use Database\Factories\TourPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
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
    'max_members',
    'status',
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
     * The columns a trip card needs. The card never shows the description,
     * and it is the one long text column on the table.
     *
     * @var list<string>
     */
    public const CARD_COLUMNS = [
        'id', 'user_id', 'title', 'slug', 'destination', 'cover_image',
        'start_date', 'end_date', 'budget_min', 'budget_max',
        'max_members', 'status',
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
            'max_members' => 'integer',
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
     * Who is doing what.
     *
     * @return HasMany<TourTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(TourTask::class)->orderBy('position');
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
            ? Storage::disk('public')->url($this->cover_image)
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
     * A trip list: the card columns, the planner loaded, soonest first.
     *
     * @param  Builder<TourPlan>  $query
     */
    #[Scope]
    protected function forListing(Builder $query): void
    {
        $query->select(self::CARD_COLUMNS)
            ->with('user:id,name,avatar')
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
            'max_members' => $this->max_members,
            'status' => $this->status,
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
            ])->all(),
            'places' => $this->places->map(fn (TourPlace $place): array => [
                'id' => $place->id,
                'name' => $place->name,
                'note' => $place->note,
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
                Storage::disk('public')->delete($photo->path);
            }

            $tour->photos()->delete();
            $tour->checklistItems()->delete();
            $tour->itineraryDays()->delete();
            $tour->places()->delete();
            $tour->tasks()->delete();
            $tour->planners()->detach();
        });
    }
}
