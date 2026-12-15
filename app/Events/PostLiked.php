<?php

namespace App\Events;

use App\Models\PostLike;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Somebody liked a travel post.
 */
class PostLiked implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public PostLike $like,
    ) {}

    /**
     * The channel this event goes out on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->like->travelPost->user_id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'post.liked';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $liker = $this->like->user;
        $post = $this->like->travelPost;
        $verb = PostLike::verb($this->like->reaction);

        return [
            'id' => $this->like->id,
            'type' => 'post.liked',
            'title' => "Somebody {$verb} your post",
            'body' => $liker->name." {$verb} your post".($post->destination ? ' about '.$post->destination : ''),
            'url' => route('posts.show', $post->id),
            'actor' => [
                'id' => $liker->id,
                'name' => $liker->name,
                'initials' => $liker->initials,
                'avatar_url' => $liker->avatar_url,
            ],
        ];
    }
}
