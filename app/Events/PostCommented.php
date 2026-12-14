<?php

namespace App\Events;

use App\Models\PostComment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Somebody commented on a travel post, or replied to a comment.
 */
class PostCommented implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public PostComment $comment,
    ) {}

    /**
     * The channel this event goes out on.
     *
     * A reply goes to the person it answers as well as the author of
     * the post, so both of them hear about it.
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('App.Models.User.'.$this->comment->travelPost->user_id),
        ];

        $parentAuthor = $this->comment->parent?->user_id;

        if ($parentAuthor !== null && $parentAuthor !== $this->comment->travelPost->user_id) {
            $channels[] = new PrivateChannel('App.Models.User.'.$parentAuthor);
        }

        return $channels;
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'post.commented';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $author = $this->comment->author;
        $post = $this->comment->travelPost;

        return [
            'id' => $this->comment->id,
            'type' => 'post.commented',
            'title' => $this->comment->isReply() ? 'Somebody replied to you' : 'Somebody commented',
            'body' => $author->name.' wrote: '.\Illuminate\Support\Str::limit((string) $this->comment->body, 80),
            'url' => route('posts.show', $post->id),
            'actor' => [
                'id' => $author->id,
                'name' => $author->name,
                'initials' => $author->initials,
                'avatar_url' => $author->avatar_url,
            ],
        ];
    }
}
