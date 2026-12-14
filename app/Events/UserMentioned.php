<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Somebody was mentioned in a post or a comment.
 */
class UserMentioned implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public User $mentioned,
        public User $actor,
        public string $context,
        public string $url,
    ) {}

    /**
     * The channel this event goes out on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->mentioned->id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'user.mentioned';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => 'mention-'.$this->actor->id.'-'.$this->mentioned->id.'-'.md5($this->url),
            'type' => 'user.mentioned',
            'title' => 'Somebody mentioned you',
            'body' => $this->actor->name.' mentioned you '.$this->context,
            'url' => $this->url,
            'actor' => [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
                'initials' => $this->actor->initials,
                'avatar_url' => $this->actor->avatar_url,
            ],
        ];
    }
}
