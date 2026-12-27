<?php

namespace App\Http\Controllers;

use App\Actions\Notify;
use App\Models\GuideProfile;
use App\Models\GuideReport;
use App\Models\GuideReview;
use App\Models\GuideService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The moderator's side of the guide marketplace.
 *
 * **A moderator is the only person who can approve a guide's listing
 * or say that a rate has been checked.** A guide may not approve their
 * own listing and may not check their own rate — if they could, the
 * check would be worth nothing.
 *
 * **What an approval means.** It means the listing may be shown. It
 * does **not** mean the person has been checked, because the app does
 * not run background checks and does not verify identity. The queue
 * says so, so a moderator is not misled into thinking they have done
 * more than they have.
 */
class GuideAdminController extends Controller
{
    /**
     * The guides waiting for a decision.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', GuideProfile::class);

        $status = $request->query('status', 'pending');

        // An unknown status would match nothing at all, which reads as
        // an empty queue rather than as a mistake.
        if (! in_array($status, ['pending', 'approved', 'all'], true)) {
            $status = 'pending';
        }

        $query = GuideProfile::query()
            ->with('owner')
            ->orderByDesc('created_at');

        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        $guides = $query->paginate(20)->withQueryString();

        $guides->setCollection(
            $guides->getCollection()
                ->map(fn (GuideProfile $guide): array => $guide->toOwnerArray()),
        );

        return Inertia::render('Guides/Admin/Index', [
            'guides' => $guides,
            'status' => $status,
        ]);
    }

    /**
     * The reports about guides.
     */
    public function reports(Request $request): Response
    {
        $this->authorize('viewAny', GuideReport::class);

        $status = $request->query('status', GuideReport::STATUS_PENDING);

        if (! in_array($status, GuideReport::STATUSES, true)) {
            $status = GuideReport::STATUS_PENDING;
        }

        $reports = GuideReport::query()
            ->with(['guide:id,name,slug', 'reporter:id,uuid,name,avatar'])
            ->where('status', $status)
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $reports->setCollection(
            $reports->getCollection()
                ->map(fn (GuideReport $report): array => $report->toModerationArray()),
        );

        return Inertia::render('Guides/Admin/Reports', [
            'reports' => $reports,
            'status' => $status,
            'statuses' => GuideReport::STATUSES,
            'reasons' => GuideReport::reasonLabels(),
            'kinds' => GuideReport::kindLabels(),
        ]);
    }

    /**
     * Approve a guide's listing, so it becomes visible to travellers.
     *
     * **This approves the listing, not the person.** The app does not
     * verify identity and does not run background checks.
     */
    public function approve(Request $request, GuideProfile $guide, Notify $notify): RedirectResponse
    {
        $this->authorize('approve', $guide);

        $wasApproved = $guide->isApproved();

        $guide->update([
            'is_approved' => true,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        // Only a listing that was not approved before is news to its
        // owner. A failed notification must not undo the approval.
        if (! $wasApproved) {
            rescue(fn () => $notify->guideApproved($guide, $request->user()), report: true);
        }

        return back()->with('status', $guide->name.' is now listed.');
    }

    /**
     * Take a guide's listing off the site.
     *
     * The row is kept, so a moderator can see what happened and the
     * guide can put it right.
     */
    public function unapprove(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('approve', $guide);

        $guide->update([
            'is_approved' => false,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return back()->with('status', $guide->name.' is no longer listed.');
    }

    /**
     * Say that the rate has been checked.
     *
     * This is the switch that makes the rate visible at all.
     */
    public function verifyRate(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('verifyRate', $guide);

        $validated = $request->validate([
            'rate_min' => ['required', 'integer', 'min:0'],
            'rate_max' => ['required', 'integer', 'min:0', 'gte:rate_min'],
            'currency' => ['required', 'string', 'size:3', Rule::in(\App\Support\Money::currencies())],
        ]);

        $guide->update([
            ...$validated,
            'rate_verified' => true,
            'rate_verified_at' => now(),
        ]);

        return back()->with('status', 'The rate of '.$guide->name.' has been checked.');
    }

    /**
     * Say that the rate could not be checked.
     *
     * The rate is kept on the row — it may well be right — but it is
     * **not shown**.
     */
    public function unverifyRate(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('verifyRate', $guide);

        $guide->update([
            'rate_verified' => false,
            'rate_verified_at' => null,
        ]);

        return back()->with('status', 'The rate of '.$guide->name.' is no longer shown.');
    }

    /**
     * Remove a guide from the site.
     */
    public function destroy(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('delete', $guide);

        $guide->delete();

        return back()->with('status', 'The guide has been removed.');
    }

    /**
     * What a moderator did about a report.
     */
    public function resolveReport(Request $request, GuideReport $report): RedirectResponse
    {
        $this->authorize('viewAny', GuideReport::class);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(GuideReport::STATUSES)],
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
     * The reviews queue.
     */
    public function reviews(Request $request): Response
    {
        $this->authorize('viewAny', GuideReview::class);

        $reviews = GuideReview::query()
            ->with(['guide:id,name,slug', 'author:id,uuid,name,avatar', 'request:id,status,travel_date'])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $reviews->setCollection(
            $reviews->getCollection()
                ->map(fn (GuideReview $review): array => [
                    'id' => $review->id,
                    'guide_name' => $review->guide?->name,
                    'guide_slug' => $review->guide?->slug,
                    'author' => $review->author?->toSummaryArray(),
                    'rating' => $review->rating,
                    'body' => $review->body,
                    'is_approved' => $review->is_approved,
                    'created_at' => $review->created_at?->toIso8601String(),
                ]),
        );

        return Inertia::render('Guides/Admin/Reviews', [
            'reviews' => $reviews,
        ]);
    }

    /**
     * Hide a review, or put it back.
     */
    public function toggleReview(Request $request, GuideReview $review): RedirectResponse
    {
        $this->authorize('moderate', $review);

        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('status', $review->is_approved
            ? 'The review is showing again.'
            : 'The review is hidden.');
    }

    /**
     * Add a guide on somebody's behalf.
     *
     * A moderator can add a guide who cannot manage their own account
     * yet. The listing starts **unapproved**, like any other — the
     * check still happens.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', GuideProfile::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'languages' => ['nullable', 'array', 'max:14'],
            'languages.*' => ['string', Rule::in(GuideProfile::LANGUAGES)],
            'destinations' => ['nullable', 'array', 'max:40'],
            'destinations.*' => ['string', 'max:200'],
            'specialities' => ['nullable', 'array', 'max:14'],
            'specialities.*' => ['string', Rule::in(GuideProfile::SPECIALITIES)],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:200'],
        ]);

        $guide = GuideProfile::query()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'is_approved' => false,
            'rate_verified' => false,
        ]);

        return back()->with('status', $guide->name.' has been added and is waiting to be checked.');
    }

    /**
     * Check a service's price.
     */
    public function verifyServicePrice(Request $request, GuideService $service): RedirectResponse
    {
        $this->authorize('viewAny', GuideProfile::class);

        $validated = $request->validate([
            'price_min' => ['required', 'integer', 'min:0'],
            'price_max' => ['required', 'integer', 'min:0', 'gte:price_min'],
            'currency' => ['required', 'string', 'size:3', Rule::in(\App\Support\Money::currencies())],
        ]);

        $service->update([
            ...$validated,
            'price_verified' => true,
            'price_verified_at' => now(),
        ]);

        return back()->with('status', 'The price of '.$service->title.' has been checked.');
    }

    /**
     * A slug nobody else is using.
     */
    private function uniqueSlug(string $name): string
    {
        $base = str($name)->slug()->value() ?: 'guide';

        $slug = $base;
        $suffix = 2;

        while (GuideProfile::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
