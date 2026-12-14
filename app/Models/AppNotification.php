<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing that happened, that the person is told about.
 *
 * **The app's own table, not Laravel's.** Laravel ships a
 * `notifications` table with a `data` JSON blob and a `type` column.
 * This one has a **category** the reader can switch off, a
 * **dedupe key** so a retried job cannot write the same notification
 * twice, and a `subject` pair so the notification still points at the
 * thing it is about after the thing has changed.
 *
 * **A notification carries no secret.** The body is a sentence the
 * reader is already entitled to — "Rafi applied to join Sajek Hill
 * Trek" — and never the private content of the thing it is about. A
 * chat notification says a message arrived; it does not carry the
 * message.
 */
#[Fillable([
    'user_id',
    'category',
    'type',
    'title',
    'body',
    'url',
    'actor_id',
    'subject_type',
    'subject_id',
    'dedupe_key',
    'read_at',
    'emailed_at',
])]
class AppNotification extends Model
{
    /** @use HasFactory<\Database\Factories\AppNotificationFactory> */
    use HasFactory;

    /**
     * The table this model lives in.
     *
     * Laravel would resolve `AppNotification` to `app_notifications`,
     * but the table is named `notifications` — so the name is stated
     * here rather than left to the guesswork.
     */
    protected $table = 'notifications';

    /**
     * The categories a notification can fall into.
     *
     * These are the switches on the person's settings page. A category
     * is a **kind of thing**, not a kind of urgency — an SOS alert and
     * a like are both things the person may want to be told about.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_TRIPS,
        self::CATEGORY_CHAT,
        self::CATEGORY_SOCIAL,
        self::CATEGORY_TASKS,
        self::CATEGORY_MONEY,
        self::CATEGORY_DECISIONS,
        self::CATEGORY_SAFETY,
        self::CATEGORY_GUIDES,
    ];

    /**
     * Somebody applied to join a trip, or a trip changed.
     */
    public const CATEGORY_TRIPS = 'trips';

    /**
     * A message arrived in a room.
     */
    public const CATEGORY_CHAT = 'chat';

    /**
     * A post was liked, commented on, or somebody followed.
     */
    public const CATEGORY_SOCIAL = 'social';

    /**
     * A checklist item or a task changed.
     */
    public const CATEGORY_TASKS = 'tasks';

    /**
     * An expense was added, or a settlement changed.
     */
    public const CATEGORY_MONEY = 'money';

    /**
     * A poll was opened, answered, or closed.
     */
    public const CATEGORY_DECISIONS = 'decisions';

    /**
     * A check-in, a location share, or an SOS alert.
     */
    public const CATEGORY_SAFETY = 'safety';

    /**
     * A guide answered a request, or a review was written.
     */
    public const CATEGORY_GUIDES = 'guides';

    /**
     * The labels the category list is shown with.
     *
     * @return array<string, string>
     */
    public static function categoryLabels(): array
    {
        return [
            self::CATEGORY_TRIPS => 'Trip activity',
            self::CATEGORY_CHAT => 'Chat messages',
            self::CATEGORY_SOCIAL => 'Likes, comments and follows',
            self::CATEGORY_TASKS => 'Checklist and tasks',
            self::CATEGORY_MONEY => 'Expenses and balances',
            self::CATEGORY_DECISIONS => 'Polls and decisions',
            self::CATEGORY_SAFETY => 'Safety and check-ins',
            self::CATEGORY_GUIDES => 'Guides and requests',
        ];
    }

    /**
     * The categories whose mail is sent by default.
     *
     * The in-app notification is made for **every** category. It is the
     * email that a person may not want — an email is the one that
     * reaches a phone that is not looking at the app.
     *
     * @var list<string>
     */
    public const EMAIL_CATEGORIES = [
        self::CATEGORY_TRIPS,
        self::CATEGORY_CHAT,
        self::CATEGORY_DECISIONS,
        self::CATEGORY_SAFETY,
        self::CATEGORY_GUIDES,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'emailed_at' => 'datetime',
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
     * Who did it.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Whether the person has read this.
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * Whether the person has not read this.
     */
    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    /**
     * The label the category is shown with.
     */
    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? $this->category;
    }

    /**
     * Narrow a query to one person's notifications.
     *
     * @param  Builder<AppNotification>  $query
     */
    #[Scope]
    protected function forUser(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id);
    }

    /**
     * Narrow a query to the ones nobody has read.
     *
     * @param  Builder<AppNotification>  $query
     */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /**
     * The notification as the list shows it.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'category_label' => $this->categoryLabel(),
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'is_read' => $this->isRead(),
            'read_at' => $this->read_at?->toIso8601String(),
            'actor' => $this->relationLoaded('actor')
                ? $this->actor?->toSummaryArray()
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
