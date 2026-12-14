<?php

namespace App\Policies;

use App\Models\AccommodationListingReport;
use App\Models\User;

/**
 * Who may see the reports queue about accommodation listings.
 */
class AccommodationListingReportPolicy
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
    public function resolve(User $user, AccommodationListingReport $report): bool
    {
        return $user->isModerator();
    }
}
