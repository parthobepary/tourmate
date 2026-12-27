<?php

namespace App\Http\Controllers;

use App\Actions\CheckPlanLimit;
use App\Actions\Notify;
use App\Models\GuideBookingRequest;
use App\Models\GuideBookingRequestEvent;
use App\Models\GuideProfile;
use App\Models\GuideService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The guide's own side of the marketplace.
 *
 * **The rules this controller works by:**
 *
 * - **A guide may edit their own listing and nobody else's.**
 * - **A guide may not approve their own listing and may not mark their
 *   own rate as checked.** If they could, the check would be worth
 *   nothing. The controller never writes those two flags — only a
 *   moderator's does.
 * - **A request's status is explicit and every change is recorded**, so
 *   the traveller can see what happened and when.
 */
class GuideOwnerController extends Controller
{
    /**
     * The guide's dashboard.
     */
    public function index(Request $request): Response
    {
        $guides = GuideProfile::query()
            ->where('user_id', $request->user()->id)
            ->with('services')
            ->orderBy('name')
            ->get();

        return Inertia::render('Guides/Owner/Index', [
            'guides' => $guides
                ->map(fn (GuideProfile $guide): array => $guide->toOwnerArray())
                ->values()
                ->all(),
            'languages' => GuideProfile::languageLabels(),
            'applicant' => [
                'name' => $request->user()->name,
                'phone' => $request->user()->phone,
            ],
        ]);
    }

    /**
     * Apply to be a guide.
     *
     * Any signed-in person may ask to be listed. The listing is theirs
     * from the start, but it is **not approved**: it waits in the
     * moderators' Pending tab and is hidden from the search until one
     * of them approves it. The person cannot approve it themselves.
     */
    public function store(Request $request, CheckPlanLimit $checkLimit, Notify $notify): RedirectResponse
    {
        $user = $request->user();

        $current = GuideProfile::query()->where('user_id', $user->id)->count();
        $limit = $checkLimit->check($user, 'guide_profiles', $current);

        if (! $limit['allowed']) {
            return back()->with('error', $limit['message']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'bio' => ['required', 'string', 'min:30', 'max:3000'],
            'destinations' => ['required', 'array', 'min:1', 'max:40'],
            'destinations.*' => ['string', 'max:200'],
            'languages' => ['nullable', 'array', 'max:14'],
            'languages.*' => ['string', Rule::in(GuideProfile::LANGUAGES)],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'phone' => ['required', 'string', 'max:50'],
        ]);

        $guide = GuideProfile::query()->create([
            ...$validated,
            'user_id' => $user->id,
            'email' => $user->email,
            'slug' => $this->uniqueSlug($validated['name']),
            'is_approved' => false,
            'rate_verified' => false,
        ]);

        // A notification that fails must not lose the application.
        rescue(fn () => $notify->guideApplied($guide), report: true);

        return redirect()
            ->route('guides.owner.show', $guide->slug)
            ->with('status', 'Your guide application has been sent. A moderator will check it — meanwhile you can add your rate and services.');
    }

    /**
     * One guide's dashboard, with their requests.
     */
    public function show(Request $request, GuideProfile $guide): Response
    {
        // The dashboard lists the travellers who have asked this guide
        // for something, so it is not the public guide page — the
        // ability is `manage`, not `view`.
        $this->authorize('manage', $guide);

        $guide->load('services');

        $requests = GuideBookingRequest::query()
            ->where('guide_profile_id', $guide->id)
            ->with(['traveller', 'service', 'events'])
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Guides/Owner/Show', [
            'guide' => $guide->toOwnerArray(),
            'requests' => $requests
                ->map(fn (GuideBookingRequest $bookingRequest): array => $bookingRequest->toGuideArray())
                ->values()
                ->all(),
            'services' => $guide->services
                ->map(fn (GuideService $service): array => $service->toOwnerArray())
                ->values()
                ->all(),
            // The labels for the language and speciality tick boxes, so
            // the form does not have to carry the list itself.
            'languages' => GuideProfile::languageLabels(),
            'specialities' => GuideProfile::specialityLabels(),
        ]);
    }

    /**
     * Change the guide's own details.
     */
    public function update(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('update', $guide);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'photo_url' => ['nullable', 'string', 'max:500'],
            'languages' => ['nullable', 'array', 'max:14'],
            'languages.*' => ['string', Rule::in(GuideProfile::LANGUAGES)],
            'destinations' => ['nullable', 'array', 'max:40'],
            'destinations.*' => ['string', 'max:200'],
            'specialities' => ['nullable', 'array', 'max:14'],
            'specialities.*' => ['string', Rule::in(GuideProfile::SPECIALITIES)],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:200'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'rate_min' => ['nullable', 'integer', 'min:0'],
            'rate_max' => ['nullable', 'integer', 'min:0', 'gte:rate_min'],
            'currency' => ['nullable', 'string', 'size:3', Rule::in(\App\Support\Money::currencies())],
        ]);

        // A rate the guide has changed is a rate nobody has checked, so
        // it goes back in the queue — the same rule the accommodation
        // catalogue uses.
        $rateChanged = $this->rateHasChanged($guide, $validated);

        // The rate itself **is** written — the guide may change it
        // freely, and a moderator may check it afterwards. What the
        // guide may not do is keep the old check on a new number.
        $data = $validated;

        DB::transaction(function () use ($guide, $data, $rateChanged): void {
            $guide->fill($data);

            if ($rateChanged) {
                $guide->rate_verified = false;
                $guide->rate_verified_at = null;
            }

            $guide->save();
        });

        return back()->with('status', 'Your profile has been saved.');
    }

    /**
     * Add a service.
     */
    public function storeService(Request $request, GuideProfile $guide): RedirectResponse
    {
        $this->authorize('update', $guide);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:10080'],
            'group_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0', 'gte:price_min'],
            'currency' => ['nullable', 'string', 'size:3', Rule::in(\App\Support\Money::currencies())],
        ]);

        $position = (int) $guide->services()->max('position');

        $guide->services()->create([
            ...$validated,
            'currency' => $validated['currency'] ?? $guide->currency,
            // The price starts unchecked, whatever the guide typed.
            'price_verified' => false,
            'price_verified_at' => null,
            'position' => $position + 1,
        ]);

        return back()->with('status', 'The service has been added.');
    }

    /**
     * Change one of the guide's services.
     */
    public function updateService(Request $request, GuideProfile $guide, GuideService $service): RedirectResponse
    {
        $this->authorize('update', $guide);

        // The service must belong to this guide. A browser can send any
        // id, so the server checks.
        if ($service->guide_profile_id !== $guide->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:10080'],
            'group_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0', 'gte:price_min'],
            'currency' => ['nullable', 'string', 'size:3', Rule::in(\App\Support\Money::currencies())],
        ]);

        $priceChanged = $this->priceHasChanged($service, $validated);

        DB::transaction(function () use ($service, $validated, $priceChanged): void {
            $service->fill($validated);

            if ($priceChanged) {
                $service->price_verified = false;
                $service->price_verified_at = null;
            }

            $service->save();
        });

        return back()->with('status', 'The service has been saved.');
    }

    /**
     * Remove one of the guide's services.
     */
    public function destroyService(Request $request, GuideProfile $guide, GuideService $service): RedirectResponse
    {
        $this->authorize('update', $guide);

        if ($service->guide_profile_id !== $guide->id) {
            abort(404);
        }

        $service->delete();

        return back()->with('status', 'The service has been removed.');
    }

    /**
     * Accept a request.
     *
     * **This is the moment the traveller may read the guide's contact
     * details.** It is a request that has been accepted, not a
     * confirmed booking — no payment moves, and nothing is reserved.
     */
    public function acceptRequest(Request $request, GuideProfile $guide, GuideBookingRequest $bookingRequest): RedirectResponse
    {
        // The request must belong to this guide. The check comes
        // **before** the authorisation, because a request addressed to
        // another guide is a 404 — it does not exist on this page — and
        // a 403 would tell the reader it exists somewhere.
        if ($bookingRequest->guide_profile_id !== $guide->id) {
            abort(404);
        }

        $this->authorize('respond', $bookingRequest);

        $validated = $request->validate([
            'response' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->transition($bookingRequest, $request, GuideBookingRequest::STATUS_ACCEPTED, $validated['response'] ?? null);

        return back()->with('status', 'The request has been accepted. The traveller can now see your contact details.');
    }

    /**
     * Decline a request.
     */
    public function declineRequest(Request $request, GuideProfile $guide, GuideBookingRequest $bookingRequest): RedirectResponse
    {
        // As with accepting: the request has to belong to this guide,
        // and a request addressed to somebody else is a 404 rather than
        // a 403.
        if ($bookingRequest->guide_profile_id !== $guide->id) {
            abort(404);
        }

        $this->authorize('respond', $bookingRequest);

        $validated = $request->validate([
            'response' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->transition($bookingRequest, $request, GuideBookingRequest::STATUS_DECLINED, $validated['response'] ?? null);

        return back()->with('status', 'The request has been declined.');
    }

    /**
     * Move a request to a new status, and record what happened.
     */
    private function transition(
        GuideBookingRequest $bookingRequest,
        Request $request,
        string $to,
        ?string $note = null,
    ): void {
        DB::transaction(function () use ($bookingRequest, $request, $to, $note): void {
            $from = $bookingRequest->status;

            $bookingRequest->status = $to;

            if ($to === GuideBookingRequest::STATUS_ACCEPTED || $to === GuideBookingRequest::STATUS_DECLINED) {
                $bookingRequest->response = $note;
                $bookingRequest->responded_at = now();
            }

            $bookingRequest->save();

            GuideBookingRequestEvent::query()->create([
                'guide_booking_request_id' => $bookingRequest->id,
                'user_id' => $request->user()->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
            ]);
        });
    }

    /**
     * Whether the guide has changed their rate.
     *
     * @param  array<string, mixed>  $validated
     */
    private function rateHasChanged(GuideProfile $guide, array $validated): bool
    {
        if (! array_key_exists('rate_min', $validated) && ! array_key_exists('rate_max', $validated)) {
            return false;
        }

        $min = array_key_exists('rate_min', $validated) ? $validated['rate_min'] : $guide->rate_min;
        $max = array_key_exists('rate_max', $validated) ? $validated['rate_max'] : $guide->rate_max;

        return (int) $min !== (int) $guide->rate_min
            || (int) $max !== (int) $guide->rate_max;
    }

    /**
     * Whether the guide has changed the service's price.
     *
     * @param  array<string, mixed>  $validated
     */
    private function priceHasChanged(GuideService $service, array $validated): bool
    {
        if (! array_key_exists('price_min', $validated) && ! array_key_exists('price_max', $validated)) {
            return false;
        }

        $min = array_key_exists('price_min', $validated) ? $validated['price_min'] : $service->price_min;
        $max = array_key_exists('price_max', $validated) ? $validated['price_max'] : $service->price_max;

        return (int) $min !== (int) $service->price_min
            || (int) $max !== (int) $service->price_max;
    }

    /**
     * A slug no other guide has.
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
