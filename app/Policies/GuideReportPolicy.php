<?php

namespace App\Policies;

use App\Models\GuideReport;
use App\Models\User;

/**
 * Who may see the reports queue about guides, and who may resolve a
 * report.
 *
 * Only a moderator. A report is a complaint about somebody else's
 * listing or a job that went wrong, and the person it names must never
 * be the one deciding what happens with it.
 */
class GuideReportPolicy
{
    /**
     * Only a moderator may see the queue.
     */
    public function viewAny(User $user): bool
    {
        return $user->isModerator();
    }

    /**
     * Only a moderator may resolve a report.
     */
    public function resolve(User $user, GuideReport $report): bool
    {
        return $user->isModerator();
    }
}
