<?php

namespace App\Policies;

use App\Models\TravelPost;
use App\Models\User;

/**
 * Who may read, change and act on a travel post.
 *
 * Every read of a post goes through `view`, and every read of a post's
 * comments, photos or counts is reached through a post that was read
 * through this policy — so a post that should not be seen cannot be
 * reached by any of them.
 */
class TravelPostPolicy
{
    /**
     * Whether the person may read the post.
     */
    public function view(?User $user, TravelPost $post): bool
    {
        return $post->isVisibleTo($user);
    }

    /**
     * Only the author may change or remove their own post.
     */
    public function update(User $user, TravelPost $post): bool
    {
        return $post->isOwn($user);
    }

    /**
     * Only the author may remove their own post.
     */
    public function delete(User $user, TravelPost $post): bool
    {
        return $post->isOwn($user);
    }

    /**
     * Whether the person may comment on the post.
     *
     * A person may comment on a post they can read, unless the author
     * has blocked them.
     */
    public function comment(User $user, TravelPost $post): bool
    {
        if (! $post->isVisibleTo($user)) {
            return false;
        }

        return ! $user->hasBlocked($post->user_id)
            && ! $post->author?->hasBlocked($user->id);
    }

    /**
     * Whether the person may like the post.
     */
    public function like(User $user, TravelPost $post): bool
    {
        return $this->comment($user, $post);
    }

    /**
     * Whether the person may report the post.
     */
    public function report(User $user, TravelPost $post): bool
    {
        // A person may report their own post — to ask a moderator to
        // take it down — but they cannot report themselves.
        return ! $post->isOwn($user);
    }
}
