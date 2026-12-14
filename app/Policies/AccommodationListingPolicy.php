<?php

namespace App\Policies;

use App\Models\AccommodationListing;
use App\Models\User;

/**
 * Who may do what with an accommodation listing.
 *
 * The rule this policy exists to keep: **a provider's rights over their
 * own listing are kept apart from an ordinary traveller's rights over
 * every listing.**
 *
 * A traveller may look at any approved listing and shortlist it. A
 * provider may edit **their own** listing and nobody else's. A
 * moderator may approve, unapprove and remove any listing, and only a
 * moderator may say that a price has been verified.
 */
class AccommodationListingPolicy
{
    /**
     * Who may see the moderation queue.
     *
     * Only a moderator. A provider does not get a queue — they see
     * their own listing and its state.
     */
    public function viewAny(User $user): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may see the listing at all.
     *
     * An unapproved listing is visible to a moderator and to the
     * provider who owns it, and to nobody else — so a listing that has
     * not been checked never reaches a traveller.
     */
    public function view(User $user, AccommodationListing $listing): bool
    {
        if ($listing->isApproved()) {
            return true;
        }

        return $user->isModerator() || $this->owns($user, $listing);
    }

    /**
     * Who may change the listing's own details.
     *
     * A provider may edit their own listing. A moderator may edit any
     * listing — they are the ones checking the details.
     */
    public function update(User $user, AccommodationListing $listing): bool
    {
        return $user->isModerator() || $this->owns($user, $listing);
    }

    /**
     * Who may approve a listing.
     *
     * Only a moderator. A provider may not approve their own listing,
     * because that would make the check worthless.
     */
    public function approve(User $user, AccommodationListing $listing): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may say that a price has been verified.
     *
     * **Only a moderator.** This is the guard the whole phase turns on:
     * a price is shown only once somebody has checked it, and the
     * person who checks it cannot be the person who benefits from the
     * price being shown.
     */
    public function verifyPrice(User $user, AccommodationListing $listing): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may remove the listing.
     *
     * A provider may take their own listing down. A moderator may take
     * any listing down.
     */
    public function delete(User $user, AccommodationListing $listing): bool
    {
        return $user->isModerator() || $this->owns($user, $listing);
    }

    /**
     * Who may report the listing.
     *
     * Anybody. The provider cannot be the one to report their own
     * listing, because they can simply take it down instead.
     */
    public function report(User $user, AccommodationListing $listing): bool
    {
        return ! $this->owns($user, $listing);
    }

    /**
     * Whether this person manages this listing.
     */
    private function owns(User $user, AccommodationListing $listing): bool
    {
        $provider = $listing->provider;

        if ($provider === null || $provider->user_id === null) {
            return false;
        }

        return $provider->user_id === $user->id;
    }
}
