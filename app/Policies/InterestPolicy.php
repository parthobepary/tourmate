<?php

namespace App\Policies;

use App\Models\Interest;
use App\Models\User;

class InterestPolicy
{
    /**
     * The planner of the trip decides who joins. A traveller may see
     * their own application, so they can withdraw it.
     */
    public function view(User $user, Interest $interest): bool
    {
        return $this->isPlanner($user, $interest) || $interest->user_id === $user->id;
    }

    public function respond(User $user, Interest $interest): bool
    {
        return $this->isPlanner($user, $interest);
    }

    public function delete(User $user, Interest $interest): bool
    {
        return $interest->user_id === $user->id;
    }

    private function isPlanner(User $user, Interest $interest): bool
    {
        return $interest->tourPlan->user_id === $user->id;
    }
}
