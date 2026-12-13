<?php

namespace App\Policies;

use App\Models\BusBooking;
use App\Models\User;

/**
 * A booking belongs to the person who made it. Nobody else may touch it.
 */
class BusBookingPolicy
{
    public function view(User $user, BusBooking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function update(User $user, BusBooking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function delete(User $user, BusBooking $booking): bool
    {
        return $booking->user_id === $user->id;
    }
}
