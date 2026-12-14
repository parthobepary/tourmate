<?php

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;

#[Fillable([
    'type',
    'tour_plan_id',
    'name',
    'avatar',
    'last_message_at',
])]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    public const TYPE_GROUP = 'group';

    public const TYPE_DIRECT = 'direct';

    public const ROLE_OWNER = 'owner';

    public const ROLE_MEMBER = 'member';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The people in this room. Membership is a row, so a group can hold
     * any number of people and a direct chat is exactly two.
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['role', 'last_read_message_id', 'last_read_at', 'muted_at', 'joined_at'])
            ->withCasts([
                'last_read_at' => 'datetime',
                'muted_at' => 'datetime',
                'joined_at' => 'datetime',
            ])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The most recent message, for the preview line in the inbox.
     *
     * @return HasOne<Message, $this>
     */
    public function lastMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('id');
    }

    /**
     * How many messages came after the given message id. A person's own
     * messages never count as unread, and neither do system notes.
     */
    public function unreadCountAfter(?int $lastReadMessageId, ?User $user = null): int
    {
        $query = $this->messages()->where('type', '!=', Message::TYPE_SYSTEM);

        if ($lastReadMessageId) {
            $query->where('id', '>', $lastReadMessageId);
        }

        if ($user) {
            $query->where(function ($query) use ($user): void {
                $query->whereNull('sender_id')
                    ->orWhere('sender_id', '!=', $user->id);
            });
        }

        return $query->count();
    }

    /**
     * The room as the inbox needs it.
     *
     * @param  int|null  $unreadCount  Precomputed, when the caller has
     *                                  already counted the whole inbox.
     * @return array<string, mixed>
     */
    public function toInboxArray(User $user, ?int $unreadCount = null): array
    {
        $lastMessage = $this->relationLoaded('lastMessage')
            ? $this->lastMessage
            : $this->lastMessage()->first();

        $other = null;

        if ($this->type === self::TYPE_DIRECT) {
            $other = $this->members
                ->firstWhere('id', '!=', $user->id);
        }

        // The membership row is fetched once and reused for the unread
        // count and the muted flag.
        $membership = $this->members
            ->firstWhere('id', $user->id);

        return [
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->displayNameFor($user, $other),
            'avatar_url' => $this->avatarUrl(),
            'initials' => $this->initialsFor($user, $other),
            'last_message' => $lastMessage?->preview(),
            'last_message_id' => $lastMessage?->id,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'unread_count' => $unreadCount ?? 0,
            'member_count' => $this->relationLoaded('members')
                ? $this->members->count()
                : $this->members()->count(),
            'muted' => $membership?->pivot->muted_at !== null,
            'tour_slug' => $this->tourPlan?->slug,
            // The trip behind the room, so the inbox can say where the
            // group is going without a second request.
            'tour_title' => $this->tourPlan?->title,
            'tour_destination' => $this->tourPlan?->destination,
            'tour_dates' => $this->tourDates(),
        ];
    }

    /**
     * The dates of the trip behind the room, as one line.
     *
     * A trip may have no dates yet, and a direct chat has no trip at all,
     * so this says nothing rather than guessing.
     */
    private function tourDates(): ?string
    {
        $tour = $this->tourPlan;

        if ($tour === null || $tour->start_date === null || $tour->end_date === null) {
            return null;
        }

        return $tour->start_date->toDateString().' – '.$tour->end_date->toDateString();
    }

    /**
     * A group is named after its trip. A direct chat is named after the
     * other person.
     */
    private function displayNameFor(User $user, ?User $other): string
    {
        if ($this->type === self::TYPE_DIRECT) {
            return $other?->name ?? 'Conversation';
        }

        return $this->name ?? $this->tourPlan?->title ?? 'Group';
    }

    private function initialsFor(User $user, ?User $other): string
    {
        if ($this->type === self::TYPE_DIRECT) {
            return $other?->initials ?? '?';
        }

        return Str::initials($this->name ?? $this->tourPlan?->title ?? 'Group');
    }

    private function avatarUrl(): ?string
    {
        if ($this->avatar) {
            return Storage::disk('public')->url($this->avatar);
        }

        return $this->tourPlan?->cover_url;
    }

    /**
     * Whether this person has muted the room. Muting hides the
     * notifications, never the messages.
     */
    public function isMutedFor(User $user): bool
    {
        $membership = $this->relationLoaded('members')
            ? $this->members->firstWhere('id', $user->id)
            : $this->members()->where('users.id', $user->id)->first();

        return $membership?->pivot->muted_at !== null;
    }

    /**
     * Only conversations this person is a member of.
     *
     * @param  Builder<Conversation>  $query
     */
    #[Scope]
    protected function forMember(Builder $query, User $user): void
    {
        $query->whereHas(
            'members',
            fn (Builder $query) => $query->where('users.id', $user->id)
        );
    }

    /**
     * Loads everything the inbox needs in one go, so listing a person's
     * rooms does not run a query per room.
     *
     * @param  Builder<Conversation>  $query
     */
    #[Scope]
    protected function forInbox(Builder $query, User $user): void
    {
        $query->with([
            'tourPlan:id,title,slug,destination,start_date,end_date',
            'lastMessage',
            'members' => fn (BelongsToMany $query) => $query->withPivot([
                'role',
                'last_read_message_id',
                'last_read_at',
                'muted_at',
                'joined_at',
            ]),
        ]);
    }

    /**
     * How many messages each of these rooms has after that person's read
     * marker. Done in one query rather than one per room.
     *
     * @param  Collection<int, Conversation>  $conversations
     * @return array<int, int>
     */
    public static function unreadCountsFor(Collection $conversations, User $user): array
    {
        if ($conversations->isEmpty()) {
            return [];
        }

        // The read marker for each room, taken from the membership rows
        // that are already loaded.
        $readMarkers = [];

        foreach ($conversations as $conversation) {
            $membership = $conversation->members
                ->firstWhere('id', $user->id);

            $readMarkers[$conversation->id] = $membership?->pivot->last_read_message_id ?? 0;
        }

        $unread = array_fill_keys(array_keys($readMarkers), 0);

        // One query for every room: each message is counted only when it
        // is newer than that room's marker.
        $counts = DB::table('messages')
            ->join('conversation_user', function (JoinClause $join) use ($user): void {
                $join->on('conversation_user.conversation_id', '=', 'messages.conversation_id')
                    ->where('conversation_user.user_id', '=', $user->id);
            })
            ->whereIn('messages.conversation_id', array_keys($readMarkers))
            ->where('messages.type', '!=', Message::TYPE_SYSTEM)
            ->where(function (QueryBuilder $query) use ($user): void {
                $query->whereNull('messages.sender_id')
                    ->orWhere('messages.sender_id', '!=', $user->id);
            })
            // A room with no marker has nothing read yet, so every
            // message in it counts. The marker is compared this way
            // rather than directly because a null marker would make the
            // comparison false.
            ->where(function (QueryBuilder $query): void {
                $query->whereNull('conversation_user.last_read_message_id')
                    ->orWhereColumn('messages.id', '>', 'conversation_user.last_read_message_id');
            })
            ->selectRaw('messages.conversation_id, count(*) as total')
            ->groupBy('messages.conversation_id')
            ->pluck('total', 'conversation_id');

        foreach ($counts as $conversationId => $total) {
            $unread[$conversationId] = (int) $total;
        }

        return $unread;
    }
}
