<?php

namespace App\Policies;

use App\Models\EmergencyContact;
use App\Models\User;

/**
 * Who may read and change an emergency contact.
 *
 * **Only the person who named it.** A contact is private to the
 * traveller who wrote it down. Being on their trip, following them or
 * blocking them does not give anybody a look at the list.
 *
 * The exception is not a policy but a fact of the design: when the
 * traveller presses the help button, their contacts are included in
 * what the people they named are told. That is the whole purpose of
 * the list, and it happens through the SOS flow rather than through
 * somebody browsing it.
 */
class EmergencyContactPolicy
{
    /**
     * Whether the person may see the contact.
     */
    public function view(User $user, EmergencyContact $contact): bool
    {
        return $contact->user_id === $user->id;
    }

    /**
     * Whether the person may change the contact.
     */
    public function update(User $user, EmergencyContact $contact): bool
    {
        return $contact->user_id === $user->id;
    }

    /**
     * Whether the person may remove the contact.
     */
    public function delete(User $user, EmergencyContact $contact): bool
    {
        return $contact->user_id === $user->id;
    }
}
