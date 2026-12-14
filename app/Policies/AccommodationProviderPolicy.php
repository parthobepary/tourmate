<?php

namespace App\Policies;

use App\Models\AccommodationProvider;
use App\Models\User;

/**
 * Who may do what with an accommodation provider's account.
 *
 * This is deliberately a **separate policy** from
 * {@see AccommodationListingPolicy}. The two answer different
 * questions — "may this person manage this account?" and "may this
 * person publish this listing?" — and keeping them apart is what stops
 * an ordinary traveller's rights over a listing from turning into
 * rights over somebody else's account.
 */
class AccommodationProviderPolicy
{
    /**
     * Who may see the provider's dashboard.
     *
     * A provider sees their own account. A moderator sees every
     * account, because moderating a listing starts with the provider
     * behind it.
     */
    public function view(User $user, AccommodationProvider $provider): bool
    {
        return $user->isModerator() || $this->owns($user, $provider);
    }

    /**
     * Who may change the provider's details.
     *
     * The provider may change their own contact details. A moderator
     * may change any — they are the ones checking them.
     */
    public function update(User $user, AccommodationProvider $provider): bool
    {
        return $user->isModerator() || $this->owns($user, $provider);
    }

    /**
     * Who may say that the provider is verified.
     *
     * **Only a moderator.** A provider may not verify themselves.
     */
    public function verify(User $user, AccommodationProvider $provider): bool
    {
        return $user->isModerator();
    }

    /**
     * Who may create a listing under this provider.
     */
    public function createListing(User $user, AccommodationProvider $provider): bool
    {
        return $user->isModerator() || $this->owns($user, $provider);
    }

    /**
     * Whether this person manages this provider.
     */
    private function owns(User $user, AccommodationProvider $provider): bool
    {
        return $provider->user_id !== null && $provider->user_id === $user->id;
    }
}
