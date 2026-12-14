<?php

namespace App\Actions;

use App\Jobs\SendNotificationEmail;
use App\Models\AppNotification;
use App\Models\User;
use App\Support\NotificationPreferences;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Write a notification, once.
 *
 * **The rules this class exists to keep:**
 *
 * - **One event, one notification.** The `dedupe_key` is a unique
 *   index, so a job that runs twice — because a worker died, because a
 *   request was retried — cannot write the same notification twice.
 *   The second write is caught and dropped, not made into a duplicate.
 * - **The person's settings are respected.** A category the person has
 *   turned off produces no notification at all. The default is on,
 *   because silence has to be a decision somebody made.
 * - **A notification carries no secret.** The body is a sentence the
 *   reader is already entitled to. A chat notification says a message
 *   arrived; it never carries the message.
 * - **The person does not notify themselves.** Nobody gets a
 *   notification about their own action.
 */
class RecordNotification
{
    /**
     * Record a notification for one person.
     *
     * Returns the row, or null when there was nothing to record — the
     * category is switched off, the person is the actor, or the same
     * notification has already been written.
     */
    public function handle(
        User $user,
        string $category,
        string $type,
        string $title,
        string $body,
        string $url,
        ?User $actor = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?string $dedupeKey = null,
    ): ?AppNotification {
        // Nobody is told about their own action.
        if ($actor !== null && $actor->id === $user->id) {
            return null;
        }

        // The category is switched off for this person.
        if (! NotificationPreferences::wantsInApp($user, $category)) {
            return null;
        }

        $key = $dedupeKey ?? static::key($user, $type, $subjectType, $subjectId);

        try {
            $notification = AppNotification::query()->create([
                'user_id' => $user->id,
                'category' => $category,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'actor_id' => $actor?->id,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'dedupe_key' => $key,
            ]);
        } catch (Throwable $exception) {
            // The unique index refused the write. This is the retry
            // case: the notification has already been made, so there is
            // nothing to do and nothing to apologise for.
            if ($this->isDuplicate($exception)) {
                return null;
            }

            Log::warning('A notification could not be written.', [
                'user_id' => $user->id,
                'type' => $type,
                'reason' => $exception->getMessage(),
            ]);

            return null;
        }

        // The email is queued, not sent here. A slow mail server must
        // not hold up the action that caused the notification — a
        // person who liked a post should not wait for a mail server to
        // find out.
        $this->queueEmail($notification, $user);

        return $notification;
    }

    /**
     * Queue the email for a notification, if the person wants one.
     *
     * The check happens here and again in the job, because the person
     * may turn the category off between the two moments.
     */
    private function queueEmail(AppNotification $notification, User $user): void
    {
        if (! NotificationPreferences::wantsEmail($user, $notification->category)) {
            return;
        }

        SendNotificationEmail::dispatch($notification);
    }

    /**
     * Record the same notification for several people.
     *
     * The one that failed does not stop the others — one person's
     * settings are their own business.
     *
     * @param  iterable<int, User>  $users
     * @return list<AppNotification>
     */
    public function handleMany(
        iterable $users,
        string $category,
        string $type,
        string $title,
        string $body,
        string $url,
        ?User $actor = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?string $dedupeKey = null,
    ): array {
        $made = [];

        foreach ($users as $user) {
            $notification = $this->handle(
                $user,
                $category,
                $type,
                $title,
                $body,
                $url,
                $actor,
                $subjectType,
                $subjectId,
                // The key carries the recipient, so the same event for
                // two people is two different notifications.
                $dedupeKey === null ? null : $dedupeKey.'|'.$user->id,
            );

            if ($notification !== null) {
                $made[] = $notification;
            }
        }

        return $made;
    }

    /**
     * The key that makes the write idempotent.
     *
     * It is built from the recipient, the type and the thing it is
     * about — so the same application cannot be announced twice, but
     * the same person applying to two different trips can, and two
     * different people liking the same post each get their own.
     */
    public static function key(User $user, string $type, ?string $subjectType = null, ?int $subjectId = null): string
    {
        $parts = [
            'u'.$user->id,
            $type,
            $subjectType ?? '-',
            $subjectId ?? '-',
        ];

        return Str::limit(implode('|', $parts), 190, '');
    }

    /**
     * Whether the failure was the unique index refusing a duplicate.
     *
     * The check is on the message rather than the exception class
     * because the driver decides which exception a constraint
     * violation raises, and only SQLite and MySQL are in play here.
     */
    private function isDuplicate(Throwable $exception): bool
    {
        $message = Str::lower($exception->getMessage());

        return Str::contains($message, 'unique')
            || Str::contains($message, 'duplicate');
    }
}
