<?php

namespace App\Actions;

use App\Models\User;
use App\Support\Entitlements;

/**
 * The server-side check that a person has not gone past their plan.
 *
 * **This is the enforcement.** The pricing page shows the limits so a
 * person knows where they stand, but the page is not what stops them
 * — this is. A browser that never loaded the pricing page, or that
 * lies about what it loaded, gains nothing: the count is made here,
 * against the person's own rows, on the server.
 *
 * Every place that creates one of a limited thing calls this first.
 * The check happens **before** anything is written, so a refused
 * request leaves no half-made trip behind.
 */
class CheckPlanLimit
{
    /**
     * Whether the person may add one more of a thing.
     *
     * @param  string  $limit  The limit's key — `trips`, `photos_per_trip`.
     * @param  int  $current  How many they have right now.
     */
    public function allows(User $user, string $limit, int $current): bool
    {
        return Entitlements::allows($user, $limit, $current);
    }

    /**
     * The message to show when the person has gone past their limit.
     *
     * It says what the limit is, what the plan allows, and where to go
     * next. It never tells somebody on Premium to upgrade to Premium.
     */
    public function message(User $user, string $limit, int $current): string
    {
        return Entitlements::limitMessage($user, $limit, $current);
    }

    /**
     * The check and the message together, for the common case.
     *
     * @return array{allowed: bool, message: string|null}
     */
    public function check(User $user, string $limit, int $current): array
    {
        if ($this->allows($user, $limit, $current)) {
            return ['allowed' => true, 'message' => null];
        }

        return ['allowed' => false, 'message' => $this->message($user, $limit, $current)];
    }
}
