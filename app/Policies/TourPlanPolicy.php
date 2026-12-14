<?php

namespace App\Policies;

use App\Models\TourPlan;
use App\Models\User;

class TourPlanPolicy
{
    /**
     * The owner and anyone they invited as a co-planner can edit.
     */
    public function update(User $user, TourPlan $tourPlan): bool
    {
        return $tourPlan->isPlannedBy($user);
    }

    /**
     * Only the owner can delete. A co-planner can edit but not destroy.
     */
    public function delete(User $user, TourPlan $tourPlan): bool
    {
        return $user->is($tourPlan->user);
    }

    /**
     * Who can see the applicant list.
     */
    public function manageApplicants(User $user, TourPlan $tourPlan): bool
    {
        return $tourPlan->isPlannedBy($user);
    }

    /**
     * Who can take part in the trip: tick a checklist item off, claim a
     * task, and so on.
     */
    public function participate(User $user, TourPlan $tourPlan): bool
    {
        return $tourPlan->isPlannedBy($user)
            || $tourPlan->members()->where('users.id', $user->id)->exists();
    }

    /**
     * A trip may be reported by anybody but its own planner.
     *
     * The planner made the trip, so reporting it to a moderator is not
     * a thing they need to do.
     */
    public function report(User $user, TourPlan $tourPlan): bool
    {
        return ! $user->is($tourPlan->user);
    }
}
