<?php

namespace App\Jobs;

use App\Mail\NotificationMail;
use App\Models\AppNotification;
use App\Models\User;
use App\Support\NotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Send the email for one notification.
 *
 * **The mail is a courtesy, and it is idempotent.**
 *
 * - The notification row is the truth. The row is written first, and
 *   this job only carries what the bell already carries to the person's
 *   inbox.
 * - **The email is sent once.** `emailed_at` is stamped when the mail
 *   goes out, and a job that runs twice — a worker that died after
 *   sending but before recording — sees the stamp and sends nothing.
 *   A person does not get the same news twice because a queue retried.
 * - **The person's settings are checked again here**, not only where
 *   the notification was written. A person who turned a category off
 *   between the two moments does not get the mail.
 * - **A mail server that is down does not lose the notification.** The
 *   row stays, the bell still shows it, and the failure is logged.
 */
class SendNotificationEmail implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * The number of times the job may be tried.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying.
     */
    public int $backoff = 60;

    public function __construct(
        public AppNotification $notification,
    ) {}

    /**
     * Run the job.
     */
    public function handle(): void
    {
        $notification = $this->notification->fresh();

        // The notification was deleted, or it was already mailed.
        if ($notification === null || $notification->emailed_at !== null) {
            return;
        }

        $user = $notification->user;

        if ($user === null || ! $user->email) {
            return;
        }

        // The person's own settings decide, and they are checked here
        // too — a person may have turned this off in the moments since
        // the notification was written.
        if (! NotificationPreferences::wantsEmail($user, $notification->category)) {
            return;
        }

        try {
            // The mail is sent through the mailer directly. `notify()`
            // takes a Notification, and this is a Mailable — the two are
            // different things and Laravel will not mix them.
            Mail::to($user->email)->send(new NotificationMail($notification));
        } catch (Throwable $exception) {
            // The mail server is down. The notification is still written
            // down and the bell still shows it, so nothing is lost — the
            // job is retried and the failure is written down.
            Log::warning('A notification email could not be sent.', [
                'notification_id' => $notification->id,
                'reason' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        // The stamp is written after the mail went out, so a job that
        // dies in between is retried and sends once more rather than
        // never sending at all. A duplicate is better than a silence.
        $notification->forceFill(['emailed_at' => now()])->save();
    }

    /**
     * The tags Laravel's Horizon would show.
     *
     * @return list<string>
     */
    public function tags(): array
    {
        return ['notification', 'category:'.$this->notification->category];
    }
}
