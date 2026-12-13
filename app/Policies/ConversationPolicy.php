<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * A membership row is the whole rule. It covers both the group chat
     * for a trip and the direct chat between a planner and a traveller.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->members()->where('users.id', $user->id)->exists();
    }

    public function post(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    /**
     * Only the owner of a group can rename it or remove a member.
     */
    public function manage(User $user, Conversation $conversation): bool
    {
        return $conversation->members()
            ->where('users.id', $user->id)
            ->wherePivot('role', Conversation::ROLE_OWNER)
            ->exists();
    }
}
