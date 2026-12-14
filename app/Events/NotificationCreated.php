<?php

namespace App\Events;

use App\Models\AppNotification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A notification was written.
 *
 * The bell updates live from this. The row is the truth — this event
 * only tells the browser that there is a new row, so a person who has
 * the page open sees the count move without a refresh.
 *
 * **The payload carries no more than the notification itself.** The
 * body is a sentence the recipient is already entitled to, so there is
 * nothing private in it to leak to a channel the person is not on.
 */
class NotificationCreated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public AppNotification $notification,
    ) {}

    /**
     * The channel this event goes out on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->notification->user_id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'notification' => $this->notification->toListArray(),
            'unread_count' => $this->notification->user->unreadNotificationCount(),
        ];
    }
}
