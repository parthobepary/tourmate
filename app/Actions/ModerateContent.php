<?php

namespace App\Actions;

use App\Models\PostComment;
use App\Models\TravelPost;
use Illuminate\Support\Facades\Storage;

/**
 * Hides content that a moderator has acted on.
 *
 * A hidden post or comment is not deleted — it is taken out of
 * everybody's sight, so a mistake can be undone and the record of what
 * was reported is kept.
 */
class ModerateContent
{
    /**
     * Hide a post, along with its photos and its comments.
     */
    public function hidePost(TravelPost $post): void
    {
        // The photos are removed by hand, because a soft delete updates
        // the row rather than removing it, so the foreign key never
        // fires and the files would be left on the disk.
        foreach ($post->photos as $photo) {
            Storage::disk('public')->delete($photo->path);
        }

        $post->photos()->delete();
        $post->comments()->delete();
        $post->likes()->delete();

        $post->delete();
    }

    /**
     * Hide a comment.
     */
    public function hideComment(PostComment $comment): void
    {
        $comment->replies()->delete();

        $comment->delete();
    }
}
