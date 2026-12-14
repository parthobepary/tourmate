<?php

namespace App\Policies;

use App\Models\GuideBookingRequest;
use App\Models\User;

/**
 * Who may do what with a booking request.
 *
 * The rules this policy exists to keep:
 *
 * - **Only the two sides may see a request.** The traveller who sent it
 *   and the guide who received it. A third party has no business
 *   reading somebody's travel plans.
 * - **The guide may only answer a request that is still open.** A
 *   declined, completed or cancelled request is closed, so the record
 *   of what happened stays true.
 * - **Only the traveller may mark the job done.** The guide cannot mark
 *   their own job complete, because that is what earns the review.
 * - **Only the traveller may write the review**, and only for a request
 *   they completed.
 */
class GuideBookingRequestPolicy
{
    /**
     * Who may see the request.
     *
     * The traveller who sent it, the guide it was sent to, and a
     * moderator.
     */
    public function view(User $user, GuideBookingRequest $request): bool
    {
        if ($user->isModerator()) {
            return true;
        }

        if ($request->user_id === $user->id) {
            return true;
        }

        $guide = $request->guide;

        return $guide !== null && $guide->user_id !== null && $guide->user_id === $user->id;
    }

    /**
     * Who may answer the request — accept it or decline it.
     *
     * **Only the guide**, and only while the request is open. A request
     * that has already been declined or cancelled cannot be accepted
     * afterwards, because the record would then say two things at once.
     */
    public function respond(User $user, GuideBookingRequest $request): bool
    {
        if (! $this->isGuide($user, $request)) {
            return false;
        }

        return $request->isOpen();
    }

    /**
     * Who may cancel the request.
     *
     * Either side may cancel an open request. A traveller may also
     * cancel one the guide has accepted.
     */
    public function cancel(User $user, GuideBookingRequest $request): bool
    {
        if ($user->isModerator()) {
            return true;
        }

        if (! $request->isOpen()) {
            return false;
        }

        return $request->user_id === $user->id || $this->isGuide($user, $request);
    }

    /**
     * Who may mark the job as done.
     *
     * **Only the traveller.** The guide cannot complete their own job,
     * because completion is what earns the review, and a guide who
     * could complete a job at will could farm their own reviews.
     */
    public function complete(User $user, GuideBookingRequest $request): bool
    {
        if ($request->user_id !== $user->id) {
            return false;
        }

        return $request->status === GuideBookingRequest::STATUS_ACCEPTED;
    }

    /**
     * Whether this traveller may write a review for this request.
     *
     * **This is the eligibility check, and it is deliberately strict.**
     *
     * - the traveller must be the one who sent the request;
     * - the request must be **completed** — the traveller confirmed the
     *   job was done;
     * - the request must not already have a review;
     * - the traveller must not be the guide themselves.
     *
     * A request that was declined, cancelled, or never answered is not
     * evidence that anybody was looked after, so it cannot earn a
     * review. A guide who could complete a job at will could farm
     * their own reviews, which is why the guide is refused here.
     */
    public function createFor(User $user, GuideBookingRequest $request): bool
    {
        if ($request->user_id !== $user->id) {
            return false;
        }

        if (! $request->isCompleted()) {
            return false;
        }

        if ($request->review !== null) {
            return false;
        }

        return ! $this->isGuide($user, $request);
    }

    /**
     * Whether this person is the guide the request was sent to.
     */
    private function isGuide(User $user, GuideBookingRequest $request): bool
    {
        $guide = $request->guide;

        return $guide !== null && $guide->user_id !== null && $guide->user_id === $user->id;
    }
}
