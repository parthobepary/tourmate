<?php

namespace App\Policies;

use App\Models\Destination;
use App\Models\User;

class DestinationPolicy
{
    /**
     * Anybody may read an approved one. Until then it is for its author
     * and the moderators.
     */
    public function view(?User $user, Destination $destination): bool
    {
        return $destination->isApproved()
            || ($user !== null && $this->update($user, $destination));
    }

    public function update(User $user, Destination $destination): bool
    {
        return $user->isModerator() || $this->owns($user, $destination);
    }

    public function delete(User $user, Destination $destination): bool
    {
        return $this->update($user, $destination);
    }

    /**
     * An author may not rate their own work.
     */
    public function review(User $user, Destination $destination): bool
    {
        return $destination->isApproved() && ! $this->owns($user, $destination);
    }

    private function owns(User $user, Destination $destination): bool
    {
        return $destination->user_id !== null && $destination->user_id === $user->id;
    }
}
