<?php

use App\Models\Conversation;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id): bool {
    return (int) $user->id === (int) $id;
});

// A room's live messages. The same rule as ConversationPolicy::view —
// there has to be a membership row.
Broadcast::channel('conversation.{conversationId}', function (User $user, int $conversationId): bool {
    return Conversation::query()
        ->where('id', $conversationId)
        ->whereHas('members', fn ($query) => $query->where('users.id', $user->id))
        ->exists();
});

// A trip's board. The planners and the accepted travellers can take part
// in it, so they are the ones who may watch it.
Broadcast::channel('tour.{tourId}', function (User $user, int $tourId): bool {
    $tour = TourPlan::query()->find($tourId);

    if (! $tour) {
        return false;
    }

    return $user->can('participate', $tour);
});
