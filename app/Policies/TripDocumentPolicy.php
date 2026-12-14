<?php

namespace App\Policies;

use App\Models\TripDocument;
use App\Models\User;

/**
 * Who may see, download, change and remove a travel document.
 *
 * **The rules this policy exists to keep:**
 *
 * - **The person who put the document in the vault and the people
 *   named on the trip may read it.** Everyone else may not, and the
 *   download route asks this question again on every request — a link
 *   that worked once does not keep working.
 * - **Only the uploader may remove a document.** Removing it would
 *   take it away from the people it was shared with, so that is the
 *   uploader's call and nobody else's.
 * - **Only the uploader may share a document.** Giving somebody access
 *   to your passport scan is not a thing the app does on your behalf.
 * - **A document is never visible to somebody who is not on the trip.**
 *   Not even if they know the id.
 */
class TripDocumentPolicy
{
    /**
     * Who may see the document at all.
     *
     * The uploader, the people who were explicitly given access, the
     * trip's owner and co-planners, and the accepted members of the
     * trip.
     */
    public function view(User $user, TripDocument $document): bool
    {
        if ($this->isUploader($user, $document)) {
            return true;
        }

        if ($this->hasExplicitAccess($user, $document)) {
            return true;
        }

        $tour = $document->tourPlan;

        if ($tour === null) {
            return false;
        }

        // The trip's own people: the owner, the co-planners and the
        // accepted travellers. A document is trip content, so it goes
        // to the people who are actually on the trip.
        return $tour->isPlannedBy($user)
            || $tour->members()->where('users.id', $user->id)->exists();
    }

    /**
     * Who may download the file.
     *
     * **The same answer as `view`.** Downloading is reading, with an
     * extra step — a document you may look at is a document you may
     * take away, so the two never disagree.
     */
    public function download(User $user, TripDocument $document): bool
    {
        return $this->view($user, $document);
    }

    /**
     * Who may change the document's details.
     *
     * Only the person who put it there. A member of the trip may read
     * a document, but they may not rename it or change which trip it
     * belongs to.
     */
    public function update(User $user, TripDocument $document): bool
    {
        return $this->isUploader($user, $document);
    }

    /**
     * Who may remove the document.
     *
     * Only the person who put it there.
     */
    public function delete(User $user, TripDocument $document): bool
    {
        return $this->isUploader($user, $document);
    }

    /**
     * Who may give somebody else access to the document.
     *
     * Only the person who put it there.
     */
    public function share(User $user, TripDocument $document): bool
    {
        return $this->isUploader($user, $document);
    }

    /**
     * Whether this person put the document in the vault.
     */
    private function isUploader(User $user, TripDocument $document): bool
    {
        return $document->user_id !== null && $document->user_id === $user->id;
    }

    /**
     * Whether this person was explicitly given access.
     */
    private function hasExplicitAccess(User $user, TripDocument $document): bool
    {
        if (! $document->relationLoaded('grants')) {
            return $document->grants()->where('user_id', $user->id)->exists();
        }

        return $document->grants->contains('user_id', $user->id);
    }
}
