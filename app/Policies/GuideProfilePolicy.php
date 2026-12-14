<?php

namespace App\Policies;

use App\Models\GuideProfile;
use App\Models\User;

/**
 * Who may do what with a guide's listing.
 *
 * The rules this policy exists to keep:
 *
 * - **A guide may edit their own listing and nobody else's.** A
 *   traveller may look at any approved guide and send them a request.
 * - **Only a moderator may approve a listing.** A guide may not
 *   approve themselves, because then the approval would mean nothing.
 * - **Only a moderator may say a rate has been checked.** Same reason.
 * - **The approval is about the listing, not the person.** The app does
 *   not run background checks and does not verify identity, so there is
 *   no "verified guide" anywhere in this codebase.
 */
class GuideProfilePolicy
{
    /**
     * Who may see the moderation queue.
     */
    public function viewAny(User $user): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may see the guide at all.
     *
     * An unapproved guide is visible to a moderator and to the guide
     * who owns it, and to nobody else — so a listing that has not been
     * checked never reaches a traveller.
     */
    public function view(User $user, GuideProfile $guide): bool
    {
        if ($guide->isApproved()) {
            return true;
        }

        return $user->isModerator() || $this->owns($user, $guide);
    }

    /**
     * Who may open the guide's own dashboard.
     *
     * **The dashboard is not the public guide page.** It lists the
     * travellers who have asked this guide for something — their
     * names, their messages, their travel dates and their party sizes.
     * Only the guide who owns the listing and a moderator may see it,
     * so an approved guide's dashboard is not open to every signed-in
     * user just because their listing is public.
     */
    public function manage(User $user, GuideProfile $guide): bool
    {
        return $user->isModerator() || $this->owns($user, $guide);
    }

    /**
     * Who may change the listing's own details.
     */
    public function update(User $user, GuideProfile $guide): bool
    {
        return $user->isModerator() || $this->owns($user, $guide);
    }

    /**
     * Who may approve the listing.
     *
     * Only a moderator. A guide may not approve their own listing.
     */
    public function approve(User $user, GuideProfile $guide): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may say that a rate has been checked.
     *
     * **Only a moderator.** The person who benefits from the rate being
     * shown cannot be the person who checks it.
     */
    public function verifyRate(User $user, GuideProfile $guide): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may take the listing down.
     */
    public function delete(User $user, GuideProfile $guide): bool
    {
        return $user->isModerator() || $this->owns($user, $guide);
    }

    /**
     * Who may report the guide.
     *
     * Anybody but the guide themselves — they can take it down instead.
     */
    public function report(User $user, GuideProfile $guide): bool
    {
        return ! $this->owns($user, $guide);
    }

    /**
     * Whether this person manages this guide.
     */
    private function owns(User $user, GuideProfile $guide): bool
    {
        return $guide->user_id !== null && $guide->user_id === $user->id;
    }
}
