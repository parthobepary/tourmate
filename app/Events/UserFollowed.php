<?php

namespace App\Events;

use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Somebody started following a person.
 */
class UserFollowed implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public UserFollow $follow,
    ) {}

    /**
     * The channel this event goes out on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->follow->followed_id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'user.followed';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $follower = $this->follow->follower;

        return [
            'id' => $this->follow->id,
            'type' => 'user.followed',
            'title' => 'Somebody followed you',
            'body' => $follower->name.' is now following you',
            'url' => route('profile.show', $follower->id),
            'actor' => [
                'id' => $follower->id,
                'name' => $follower->name,
                'initials' => $follower->initials,
                'avatar_url' => $follower->avatar_url,
            ],
        ];
    }
}
