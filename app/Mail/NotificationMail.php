<?php

namespace App\Mail;

use App\Models\AppNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email a notification sends.
 *
 * **The email carries the same sentence as the bell and nothing more.**
 * A chat notification says a message arrived; it never carries the
 * message. The email is the same content in a different envelope — it
 * must not become the place where the private detail leaks, because an
 * email reaches a phone that is not looking at the app.
 *
 * **The queueing happens in the job, not here.** This mailable does not
 * implement `ShouldQueue`, because it is sent by `SendNotificationEmail`
 * — a job that is already in the queue. A mailable that queued itself
 * would be queued a second time, and the mail would sit behind the job
 * rather than going out.
 */
class NotificationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public AppNotification $notification,
    ) {}

    /**
     * The envelope: who the mail is from and what it is called.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->notification->title,
        );
    }

    /**
     * The body of the mail.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.notification',
            with: [
                'notification' => $this->notification,
                'body' => $this->notification->body,
                'url' => $this->notification->url,
            ],
        );
    }

    /**
     * The attachments. There are none, and there never will be — the
     * mail is a sentence and a link.
     *
     * @return array<int, mixed>
     */
    public function attachments(): array
    {
        return [];
    }
}
