<?php

namespace App\Http\Controllers;

use App\Models\GuideProfile;
use App\Models\GuideReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Reporting a guide, or raising a dispute about a job.
 *
 * A traveller may report a guide whose profile is misleading, who is
 * not who they say they are, or who is not responding. They may also
 * raise a **dispute** about a job that went wrong — the two are kept
 * apart because they are different things.
 *
 * The report lands in a moderator's queue.
 */
class GuideReportController extends Controller
{
    /**
     * Report a guide, or raise a dispute about a job.
     */
    public function store(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('report', $guide);

        $validated = $request->validate([
            'kind' => ['required', 'string', Rule::in(GuideReport::KINDS)],
            'reason' => ['required', 'string', Rule::in(GuideReport::REASONS)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        GuideReport::query()->create([
            'guide_profile_id' => $guide->id,
            'user_id' => $request->user()->id,
            ...$validated,
            'status' => GuideReport::STATUS_PENDING,
        ]);

        return back()->with('status', 'Thank you. We will look at this.');
    }
}
