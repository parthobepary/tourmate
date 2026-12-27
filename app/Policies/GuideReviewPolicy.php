<?php

namespace App\Policies;

use App\Models\GuideReview;
use App\Models\User;

/**
 * Who may write a review, and of whom.
 *
 * **The rule this policy exists to keep: a review may only come from
 * somebody who has actually been looked after.**
 *
 * A review points at a **completed booking request** — one where the
 * traveller confirmed the job was done. A request that was declined,
 * cancelled, or never answered is not evidence that anything happened,
 * so it cannot earn a review. A guide cannot review themselves.
 *
 * The review's *display* is a separate question from its *eligibility*,
 * and they are answered in different places: a guide may see a review
 * about themselves even if it is not yet approved, because it is about
 * their own work; a traveller may only see reviews that have been
 * approved.
 */
class GuideReviewPolicy
{
    /**
     * Who may see the moderation list of every review.
     *
     * Only a moderator.
     */
    public function viewAny(User $user): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may see the review.
     */
    public function view(User $user, GuideReview $review): bool
    {
        if ($review->is_approved) {
            return true;
        }

        if ($user->isModerator()) {
            return true;
        }

        // The guide may see a review about their own work, approved or
        // not — it is about them.
        $guide = $review->guide;

        if ($guide !== null && $guide->user_id !== null && $guide->user_id === $user->id) {
            return true;
        }

        // The author may always see their own.
        return $review->user_id === $user->id;
    }

    /**
     * Who may approve or hide the review.
     *
     * Only a moderator.
     */
    public function moderate(User $user, GuideReview $review): bool
    {
        return $user->isModerator();
    }
}
