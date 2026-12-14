<?php

namespace App\Policies;

use App\Models\User;

/**
 * Who may follow, block and report a person.
 */
class UserPolicy
{
    /**
     * A person may follow anybody but themselves.
     */
    public function follow(User $user, User $subject): bool
    {
        return ! $user->is($subject);
    }

    /**
     * A person may block anybody but themselves.
     */
    public function block(User $user, User $subject): bool
    {
        return ! $user->is($subject);
    }

    /**
     * A person may report anybody but themselves.
     */
    public function report(User $user, User $subject): bool
    {
        return ! $user->is($subject);
    }
}
