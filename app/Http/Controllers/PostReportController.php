<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostReportRequest;
use App\Models\PostComment;
use App\Models\PostReport;
use App\Models\TourPlan;
use App\Models\TravelPost;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class PostReportController extends Controller
{
    /**
     * Report a post, a comment or a person.
     */
    public function store(PostReportRequest $request): RedirectResponse
    {
        if (! $request->hasSubject()) {
            return back()->with('error', 'There is nothing to report.');
        }

        // The reporter must be able to see whatever they are reporting,
        // or the report is about something they should never have been
        // able to reach.
        if (! $this->mayReport($request)) {
            return back()->with('error', 'You cannot report that.');
        }

        PostReport::query()->create([
            'user_id' => $request->user()->id,
            'travel_post_id' => $request->input('travel_post_id'),
            'post_comment_id' => $request->input('post_comment_id'),
            'reported_user_id' => $request->input('reported_user_id'),
            'tour_plan_id' => $request->input('tour_plan_id'),
            'reason' => $request->input('reason'),
            'note' => $request->input('note'),
        ]);

        return back()->with('status', 'Thank you. We will look at this.');
    }

    /**
     * The queue of reports, for a moderator.
     *
     * The queue opens on the reports that still need a decision — a
     * moderator wants the waiting pile, not the ones already dealt
     * with. The filter is in the URL, so the view can be shared.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', PostReport::class);

        $status = $request->query('status', PostReport::STATUS_PENDING);

        // An unknown status would match nothing at all, which reads as
        // an empty queue rather than as a mistake.
        if (! in_array($status, PostReport::STATUSES, true)) {
            $status = PostReport::STATUS_PENDING;
        }

        $reports = PostReport::query()
            ->with([
                'reporter:id,uuid,name,avatar',
                'travelPost.author:id,uuid,name,avatar',
                'postComment.author:id,uuid,name,avatar',
                'reportedUser:id,uuid,name,avatar',
                'tourPlan.user:id,uuid,name,avatar',
            ])
            ->where('status', $status)
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        // The queue reads the reports through their own shape rather
        // than through the raw row: the subject is a method rather than
        // a column, and the row carries the ids of four different
        // things that a moderator does not need to see.
        $reports->setCollection(
            $reports->getCollection()
                ->map(fn (PostReport $report): array => $report->toModerationArray()),
        );

        return Inertia::render('Moderation/Reports', [
            'reports' => $reports,
            'statuses' => PostReport::STATUSES,
            'reasons' => PostReport::REASONS,
            'status' => $status,
        ]);
    }

    /**
     * What a moderator did about a report.
     */
    public function update(Request $request, PostReport $report): RedirectResponse
    {
        $this->authorize('resolve', $report);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', PostReport::STATUSES)],
            'resolution' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            ...$validated,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return back()->with('status', 'The report has been updated.');
    }

    /**
     * Whether the reporter may report what they are reporting.
     */
    private function mayReport(PostReportRequest $request): bool
    {
        $postId = $request->input('travel_post_id');

        if ($postId !== null) {
            $post = TravelPost::query()->find($postId);

            return $post !== null && $request->user()->can('report', $post);
        }

        $commentId = $request->input('post_comment_id');

        if ($commentId !== null) {
            $comment = PostComment::query()->find($commentId);

            return $comment !== null && $request->user()->can('report', $comment);
        }

        $userId = $request->input('reported_user_id');

        if ($userId !== null) {
            $subject = User::query()->find($userId);

            return $subject !== null && $request->user()->can('report', $subject);
        }

        $tourId = $request->input('tour_plan_id');

        if ($tourId !== null) {
            $tour = TourPlan::query()->find($tourId);

            // A trip the reporter could not see cannot be reported —
            // the report would be about something they should never have
            // been able to reach.
            return $tour !== null
                && $tour->isVisibleTo($request->user())
                && $request->user()->can('report', $tour);
        }

        return false;
    }
}
