<?php

namespace App\Policies;

use App\Models\PostComment;
use App\Models\User;

/**
 * Who may read, change and act on a comment.
 */
class PostCommentPolicy
{
    /**
     * A comment can be read by anybody who can read the post it is on.
     */
    public function view(?User $user, PostComment $comment): bool
    {
        return $comment->travelPost?->isVisibleTo($user) ?? false;
    }

    /**
     * Only the author may change their own comment.
     */
    public function update(User $user, PostComment $comment): bool
    {
        return $comment->user_id === $user->id;
    }

    /**
     * Only the author may remove their own comment. A moderator may
     * remove anybody's — that is what a moderator is for.
     */
    public function delete(User $user, PostComment $comment): bool
    {
        return $comment->user_id === $user->id || $user->isModerator();
    }

    /**
     * Whether the person may report the comment.
     */
    public function report(User $user, PostComment $comment): bool
    {
        return $comment->user_id !== $user->id;
    }
}
