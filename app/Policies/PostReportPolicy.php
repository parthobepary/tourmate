<?php

namespace App\Policies;

use App\Models\PostReport;
use App\Models\User;

/**
 * Who may look at the reports queue and act on it.
 */
class PostReportPolicy
{
    /**
     * Only a moderator may see the queue and resolve a report.
     */
    public function viewAny(User $user): bool
    {
        return $user->isModerator();
    }

    /**
     * Only a moderator may resolve a report.
     */
    public function resolve(User $user, PostReport $report): bool
    {
        return $user->isModerator();
    }
}
