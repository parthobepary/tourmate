<?php

namespace App\Actions;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\TourPlan;
use App\Models\User;

/**
 * Creates the conversations a trip needs: the group chat for the trip, and
 * a direct chat between the planner and one traveller.
 */
class StartConversation
{
    /**
     * The group chat for a trip. The planner is the owner.
     */
    public function forTrip(TourPlan $tour): Conversation
    {
        $conversation = Conversation::query()->firstOrCreate(
            ['tour_plan_id' => $tour->id],
            [
                'type' => Conversation::TYPE_GROUP,
                'name' => $tour->title,
            ],
        );

        $this->addMember($conversation, $tour->user, Conversation::ROLE_OWNER);

        // Everyone who helped plan the trip is in the group chat, and they
        // are owners of it — they can rename the room and manage it.
        foreach ($tour->planners as $planner) {
            $this->addMember($conversation, $planner, Conversation::ROLE_OWNER);
        }

        return $conversation;
    }

    /**
     * A direct chat between two people. Reusing the existing one means a
     * traveller and a planner only ever have one private thread.
     */
    public function between(User $first, User $second): Conversation
    {
        $existing = $this->findDirect($first, $second);

        if ($existing) {
            return $existing;
        }

        $conversation = Conversation::query()->create([
            'type' => Conversation::TYPE_DIRECT,
            'tour_plan_id' => null,
            'name' => null,
        ]);

        // A direct chat has no "joined the trip" to announce.
        $this->attach($conversation, $first, Conversation::ROLE_MEMBER);
        $this->attach($conversation, $second, Conversation::ROLE_MEMBER);

        return $conversation;
    }

    /**
     * Put someone in a room.
     */
    public function addMember(Conversation $conversation, User $user, string $role = Conversation::ROLE_MEMBER): void
    {
        if ($conversation->members()->where('users.id', $user->id)->exists()) {
            return;
        }

        $this->attach($conversation, $user, $role);

        if ($role !== Conversation::ROLE_OWNER) {
            $this->system($conversation, "{$user->name} joined the trip");
        }
    }

    /**
     * Add a member without saying anything about it.
     */
    private function attach(Conversation $conversation, User $user, string $role): void
    {
        $conversation->members()->attach($user->id, [
            'role' => $role,
            'joined_at' => now(),
            // A new member starts with everything read, so the room does
            // not show a wall of unread history.
            'last_read_message_id' => $conversation->messages()->max('id'),
            'last_read_at' => now(),
        ]);
    }

    /**
     * Remove someone from a room.
     */
    public function removeMember(Conversation $conversation, User $user): void
    {
        $conversation->members()->detach($user->id);
    }

    /**
     * A system message — no sender, and it says what happened.
     */
    public function system(Conversation $conversation, string $body): Message
    {
        $message = $conversation->messages()->create([
            'sender_id' => null,
            'body' => $body,
            'type' => Message::TYPE_SYSTEM,
        ]);

        $conversation->update(['last_message_at' => $message->created_at]);

        (new BroadcastToRoom())->handle(new MessageSent($message));

        return $message;
    }

    /**
     * The direct chat between two people, if it exists.
     */
    private function findDirect(User $first, User $second): ?Conversation
    {
        return Conversation::query()
            ->where('type', Conversation::TYPE_DIRECT)
            ->whereHas('members', fn ($query) => $query->where('users.id', $first->id))
            ->whereHas('members', fn ($query) => $query->where('users.id', $second->id))
            ->first();
    }
}
