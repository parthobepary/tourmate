<?php

namespace App\Models;

use App\Support\Entitlements;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\ImageUrl;
use App\Support\NotificationPreferences;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'email', 'password', 'avatar', 'bio', 'phone', 'gender', 'city', 'role',
    'travel_style', 'pace', 'budget_min', 'budget_max', 'discoverable',
    'notification_preferences',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * The `uuid` column is the public id used in profile links; the
     * numeric `id` stays the primary key.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * The genders a user may pick. Kept here so the form request and the
     * profile form stay in step with one another.
     *
     * @var list<string>
     */
    public const GENDERS = ['male', 'female', 'other'];

    /**
     * The ways a person may say they like to travel.
     *
     * These are choices about how to travel, not traits about a person.
     * The matching is on these and on the budget and the pace — never on
     * anything protected.
     *
     * @var list<string>
     */
    public const TRAVEL_STYLES = [
        self::STYLE_BACKPACKER,
        self::STYLE_COMFORT,
        self::STYLE_ADVENTURE,
        self::STYLE_CULTURE,
        self::STYLE_NATURE,
        self::STYLE_PHOTO,
        self::STYLE_FOOD,
        self::STYLE_SOLO,
    ];

    public const STYLE_BACKPACKER = 'backpacker';

    public const STYLE_COMFORT = 'comfort';

    public const STYLE_ADVENTURE = 'adventure';

    public const STYLE_CULTURE = 'culture';

    public const STYLE_NATURE = 'nature';

    public const STYLE_PHOTO = 'photo';

    public const STYLE_FOOD = 'food';

    public const STYLE_SOLO = 'solo';

    /**
     * How fast the group moves.
     *
     * @var list<string>
     */
    public const PACES = [
        self::PACE_RELAXED,
        self::PACE_MODERATE,
        self::PACE_PACKED,
    ];

    public const PACE_RELAXED = 'relaxed';

    public const PACE_MODERATE = 'moderate';

    public const PACE_PACKED = 'packed';

    /**
     * The readable names for the travel styles and the paces, so the
     * server and the interface never drift apart.
     *
     * @return array<string, string>
     */
    public static function travelStyleLabels(): array
    {
        return [
            self::STYLE_BACKPACKER => 'Backpacker',
            self::STYLE_COMFORT => 'Comfort traveller',
            self::STYLE_ADVENTURE => 'Adventurer',
            self::STYLE_CULTURE => 'Culture and history',
            self::STYLE_NATURE => 'Nature and wildlife',
            self::STYLE_PHOTO => 'Photography',
            self::STYLE_FOOD => 'Food and street food',
            self::STYLE_SOLO => 'Independent traveller',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function paceLabels(): array
    {
        return [
            self::PACE_RELAXED => 'Relaxed — plenty of time',
            self::PACE_MODERATE => 'Moderate — a steady pace',
            self::PACE_PACKED => 'Packed — see everything',
        ];
    }

    /**
     * The roles a person may hold. A moderator can look at the reports
     * and hide what should not be there; an admin can do that and also
     * change a person's role.
     *
     * @var list<string>
     */
    public const ROLES = [
        self::ROLE_USER,
        self::ROLE_MODERATOR,
        self::ROLE_ADMIN,
    ];

    public const ROLE_USER = 'user';

    public const ROLE_MODERATOR = 'moderator';

    public const ROLE_ADMIN = 'admin';

    /**
     * @var list<string>
     */
    protected $appends = ['avatar_url', 'initials'];

    /**
     * The trips this user has posted.
     *
     * @return HasMany<TourPlan, $this>
     */
    public function tourPlans(): HasMany
    {
        return $this->hasMany(TourPlan::class);
    }

    /**
     * The trips this user helps plan, but does not own.
     *
     * @return BelongsToMany<TourPlan, $this>
     */
    public function coPlannedTours(): BelongsToMany
    {
        return $this->belongsToMany(TourPlan::class, 'trip_planners')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * The bus bookings this person is keeping track of.
     *
     * @return HasMany<BusBooking, $this>
     */
    public function busBookings(): HasMany
    {
        return $this->hasMany(BusBooking::class);
    }

    /**
     * The people to call if something goes wrong.
     *
     * These are private to this person. They are never on a public
     * profile and never in the traveller directory.
     *
     * @return HasMany<EmergencyContact, $this>
     */
    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(EmergencyContact::class)->orderBy('position');
    }

    /**
     * What this person has been told about.
     *
     * The notification centre. These rows survive a refresh, so a
     * traveller who closed the tab has not lost the message about the
     * trip they applied to.
     *
     * @return HasMany<AppNotification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    /**
     * The ones nobody has read.
     *
     * @return HasMany<AppNotification, $this>
     */
    public function unreadNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class)->unread()->latest();
    }

    /**
     * What this person has paid for.
     *
     * A person has at most one subscription, so this is a
     * `hasOne` and not a `hasMany`. The plan itself lives in
     * `config/plans.php` — this row only records who has paid, until
     * when, and whether it was cancelled.
     *
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * Every billing event about this person.
     *
     * The ledger is kept even after a subscription is gone, because it
     * is the record of what was bought and paid for.
     *
     * @return HasMany<BillingEvent, $this>
     */
    public function billingEvents(): HasMany
    {
        return $this->hasMany(BillingEvent::class)->latest();
    }

    /**
     * The plan this person is on right now.
     *
     * @see Entitlements
     */
    public function plan(): string
    {
        return Entitlements::planFor($this);
    }

    /**
     * Whether this person is on a paid plan.
     */
    public function isPremium(): bool
    {
        return Entitlements::isPremium($this);
    }

    /**
     * The places this person has saved to their own list.
     *
     * This is the traveller's wishlist. It is private to them, and it
     * is deliberately not the trip's list — a place saved for later is
     * a different thing from a place the group is going to.
     *
     * @return HasMany<SavedPlace, $this>
     */
    public function savedPlaces(): HasMany
    {
        return $this->hasMany(SavedPlace::class)->latest();
    }

    /**
     * The properties this person manages.
     *
     * A provider's account is a different thing from a traveller's: it
     * gives them rights over **their own** listing and nothing else.
     *
     * @return HasMany<AccommodationProvider, $this>
     */
    public function accommodationProviders(): HasMany
    {
        return $this->hasMany(AccommodationProvider::class);
    }

    /**
     * The guides this person has listed.
     *
     * A guide's profile is a different thing from a traveller's: it
     * gives them rights over **their own** listing and nothing else.
     *
     * @return HasMany<GuideProfile, $this>
     */
    public function guideProfiles(): HasMany
    {
        return $this->hasMany(GuideProfile::class);
    }

    /**
     * The requests this traveller has sent to guides.
     *
     * @return HasMany<GuideBookingRequest, $this>
     */
    public function guideBookingRequests(): HasMany
    {
        return $this->hasMany(GuideBookingRequest::class);
    }

    /**
     * The places this person has been sharing their location from.
     *
     * @return HasMany<LocationShare, $this>
     */
    public function locationShares(): HasMany
    {
        return $this->hasMany(LocationShare::class);
    }

    /**
     * The documents this person has put into a trip's vault.
     *
     * @return HasMany<TripDocument, $this>
     */
    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(TripDocument::class, 'user_id');
    }

    /**
     * The documents this person has been explicitly given access to.
     *
     * @return BelongsToMany<TripDocument, $this>
     */
    public function sharedDocuments(): BelongsToMany
    {
        return $this->belongsToMany(TripDocument::class, 'trip_document_access');
    }

    /**
     * The offline bundles this person holds for their trips.
     *
     * @return HasMany<TripOfflineBundle, $this>
     */
    public function offlineBundles(): HasMany
    {
        return $this->hasMany(TripOfflineBundle::class);
    }

    /**
     * The shares this person has been chosen to see.
     *
     * @return BelongsToMany<LocationShare, $this>
     */
    public function sharedLocations(): BelongsToMany
    {
        return $this->belongsToMany(LocationShare::class, 'location_share_recipients');
    }

    /**
     * The safety check-ins this person has left.
     *
     * @return HasMany<SafetyCheckin, $this>
     */
    public function safetyCheckins(): HasMany
    {
        return $this->hasMany(SafetyCheckin::class);
    }

    /**
     * The help alerts this person has sent.
     *
     * @return HasMany<SosAlert, $this>
     */
    public function sosAlerts(): HasMany
    {
        return $this->hasMany(SosAlert::class);
    }

    /**
     * The help alerts this person has been told about.
     *
     * @return BelongsToMany<SosAlert, $this>
     */
    public function sosAlertsReceived(): BelongsToMany
    {
        return $this->belongsToMany(SosAlert::class, 'sos_alert_recipients')
            ->withPivot('acknowledged_at')
            ->withTimestamps();
    }

    /**
     * The things this person says they are into.
     *
     * @return HasMany<UserTravelInterest, $this>
     */
    public function travelInterests(): HasMany
    {
        return $this->hasMany(UserTravelInterest::class);
    }

    /**
     * The travel posts this person has written.
     *
     * @return HasMany<TravelPost, $this>
     */
    public function travelPosts(): HasMany
    {
        return $this->hasMany(TravelPost::class);
    }

    /**
     * The people this person follows.
     *
     * @return BelongsToMany<User, $this>
     */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'follower_id', 'followed_id')
            ->withTimestamps();
    }

    /**
     * The people who follow this person.
     *
     * @return BelongsToMany<User, $this>
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_follows', 'followed_id', 'follower_id')
            ->withTimestamps();
    }

    /**
     * The people this person has blocked.
     *
     * @return BelongsToMany<User, $this>
     */
    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_blocks', 'blocker_id', 'blocked_id')
            ->withTimestamps();
    }

    /**
     * The people who have blocked this person.
     *
     * @return BelongsToMany<User, $this>
     */
    public function blockers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'user_blocks', 'blocked_id', 'blocker_id')
            ->withTimestamps();
    }

    /**
     * Whether this person follows another one.
     */
    public function isFollowing(int $userId): bool
    {
        if ($userId === $this->id) {
            return false;
        }

        return $this->following()->where('users.id', $userId)->exists();
    }

    /**
     * Whether this person has blocked another one.
     */
    public function hasBlocked(int $userId): bool
    {
        if ($userId === $this->id) {
            return false;
        }

        return $this->blockedUsers()->where('users.id', $userId)->exists();
    }

    /**
     * The ids of the people this person follows.
     *
     * @return list<int>
     */
    public function followingIds(): array
    {
        return $this->following()->pluck('users.id')->all();
    }

    /**
     * The ids of the people this person has blocked.
     *
     * @return list<int>
     */
    public function blockedIds(): array
    {
        return $this->blockedUsers()->pluck('users.id')->all();
    }

    /**
     * The ids of the people who have blocked this person.
     *
     * @return list<int>
     */
    public function blockerIds(): array
    {
        return $this->blockers()->pluck('users.id')->all();
    }

    /**
     * The same three lists as subqueries, for a page that only filters by
     * them: the database does it in one trip instead of one for each list.
     */
    public function blockedIdsQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('user_blocks')->where('blocker_id', $this->id)->select('blocked_id');
    }

    public function blockerIdsQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('user_blocks')->where('blocked_id', $this->id)->select('blocker_id');
    }

    public function followingIdsQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('user_follows')->where('follower_id', $this->id)->select('followed_id');
    }

    /**
     * The ids of the trips whose members-only posts this person may read.
     *
     * A post that is only visible to the travellers of a trip is read
     * by the trip's own planners and the travellers who were accepted
     * onto it.
     *
     * @return list<int>
     */
    public function readableTripIds(): array
    {
        $ownedIds = $this->tourPlans()->pluck('id')->all();

        $plannerIds = $this->coPlannedTours()->pluck('tour_plans.id')->all();

        // The trips this person was accepted onto. The pivot is read
        // directly, because the trip's own `members` relation would
        // load the whole trip.
        $memberIds = DB::table('interests')
            ->where('status', Interest::STATUS_ACCEPTED)
            ->where('user_id', $this->id)
            ->pluck('tour_plan_id')
            ->all();

        return array_values(array_unique([
            ...$ownedIds,
            ...$plannerIds,
            ...$memberIds,
        ]));
    }

    /**
     * Whether this person may moderate the site's content.
     */
    public function isModerator(): bool
    {
        return in_array($this->role, [self::ROLE_MODERATOR, self::ROLE_ADMIN], true);
    }

    /**
     * What this person wants to be told about.
     *
     * Every switch is on unless the person turned it off, so somebody
     * who has never opened the settings page is not silently missing
     * an application or an SOS.
     *
     * @return array<string, array<string, bool>>
     */
    public function notificationPreferences(): array
    {
        return NotificationPreferences::for($this);
    }

    /**
     * How many notifications this person has not read.
     */
    public function unreadNotificationCount(): int
    {
        return $this->notifications()->unread()->count();
    }

    /**
     * The travellers who may be found at all.
     *
     * A person who has turned discovery off is left out of the
     * directory and out of everybody's search results. Their trips and
     * their posts are untouched — this is only about being found as a
     * person.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function discoverable(Builder $query): void
    {
        $query->where('discoverable', true);
    }

    /**
     * The travellers a given person is allowed to find.
     *
     * A blocked person does not appear, and the blocked person does not
     * see them either. The reader is left out of their own results.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $user): void
    {
        if ($user === null) {
            // A guest sees everybody who has turned discovery on.
            return;
        }

        $query->where('id', '!=', $user->id)
            ->whereNotIn('id', $user->blockedIdsQuery())
            ->whereNotIn('id', $user->blockerIdsQuery());
    }

    /**
     * Whether this person is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'budget_min' => 'integer',
            'budget_max' => 'integer',
            'discoverable' => 'boolean',
            'notification_preferences' => 'array',
        ];
    }

    /**
     * Public URL of the uploaded avatar, or null when there isn't one.
     * The front end falls back to initials rather than a placeholder image.
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar
            ? ImageUrl::for($this->avatar)
            : null);
    }

    /**
     * Up to two initials, used by the avatar fallback.
     */
    protected function initials(): Attribute
    {
        return Attribute::get(function (): string {
            // Str::initials() takes the first letter of every word, but the
            // avatar only has room for two.
            $initials = Str::upper(Str::limit(Str::initials((string) $this->name), 2, ''));

            return $initials !== '' ? $initials : '?';
        });
    }

    /**
     * This person, as the front end needs them: enough to draw an avatar
     * and put a name on it.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'avatar_url' => $this->avatar_url,
            'initials' => $this->initials,
        ];
    }

    /**
     * The person's travel preferences, as the front end needs them.
     *
     * The budget is in the minor units of the currency, the same as
     * everywhere else in the project.
     *
     * @return array<string, mixed>
     */
    public function toPreferencesArray(): array
    {
        return [
            'travel_style' => $this->travel_style,
            'travel_style_label' => $this->travel_style
                ? (self::travelStyleLabels()[$this->travel_style] ?? $this->travel_style)
                : null,
            'pace' => $this->pace,
            'pace_label' => $this->pace
                ? (self::paceLabels()[$this->pace] ?? $this->pace)
                : null,
            'budget_min' => $this->budget_min,
            'budget_max' => $this->budget_max,
            'discoverable' => (bool) $this->discoverable,
            'interests' => $this->relationLoaded('travelInterests')
                ? $this->travelInterests->pluck('interest')->values()->all()
                : [],
        ];
    }
}
