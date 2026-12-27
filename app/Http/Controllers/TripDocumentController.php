<?php

namespace App\Http\Controllers;

use App\Actions\CheckPlanLimit;
use App\Actions\StoreTripDocument;
use App\Http\Requests\TripDocumentRequest;
use App\Models\TourPlan;
use App\Models\TripDocument;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A trip's private document vault.
 *
 * **The rules this controller works by:**
 *
 * - **A document belongs to the trip and to the people named on it.**
 *   It is not visible to the whole trip by default and it is never
 *   visible to somebody who is not on it.
 * - **The file is on the private disk.** There is no public URL, so a
 *   document cannot be crawled, embedded or shared by copying a link.
 * - **The authorisation is re-checked on every download.** A link that
 *   worked once does not keep working, and a link that is forwarded
 *   does not open.
 * - **A sensitive document is not cached offline by default.** A
 *   passport scan is kept in the vault, not in a phone's cache.
 */
class TripDocumentController extends Controller
{
    /**
     * The trip's vault.
     */
    public function index(Request $request, TourPlan $tour): Response
    {
        $this->authorize('participate', $tour);

        $documents = TripDocument::query()
            ->where('tour_plan_id', $tour->id)
            ->with(['uploader:id,uuid,name,avatar', 'grants'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $categories = TripDocument::CATEGORIES;

        return Inertia::render('TripDocuments/Index', [
            'tour' => [
                'id' => $tour->id,
                'slug' => $tour->slug,
                'title' => $tour->title,
                'destination' => $tour->destination,
            ],
            // Who is asking. The page needs to know which documents
            // this person put there, because only the uploader may
            // change, share or remove one.
            'userId' => $request->user()->id,
            'documents' => $documents
                ->map(fn (TripDocument $document): array => $document->toListArray())
                ->values()
                ->all(),
            'categories' => $categories,
            'category_labels' => TripDocument::categoryLabels(),
            // The people the document may be shared with: the people
            // actually on the trip.
            'members' => $this->members($tour)
                ->map(fn (User $member): array => [
                    ...$member->toSummaryArray(),
                    'city' => $member->city,
                ])
                ->all(),
        ]);
    }

    /**
     * Put a document into the vault.
     */
    public function store(
        TripDocumentRequest $request,
        TourPlan $tour,
        StoreTripDocument $storeDocument,
        CheckPlanLimit $checkLimit,
    ): RedirectResponse {
        $this->authorize('participate', $tour);

        // The plan's limit on documents per trip, checked on the
        // server before anything is written.
        $documents = $tour->documents()->count();

        if (! $checkLimit->allows($tour->user, 'documents_per_trip', $documents)) {
            return back()->with('error', $checkLimit->message($tour->user, 'documents_per_trip', $documents));
        }

        $data = $request->documentData();

        // The category decides the sensitivity, not the client. A
        // browser can send any flag it likes, so the flag is derived
        // here from the category the server accepted.
        $data['is_sensitive'] = in_array(
            $data['category'],
            TripDocument::SENSITIVE_CATEGORIES,
            true
        );

        // A sensitive document is never cached offline by default, even
        // if the request tried to ask for it.
        if ($data['is_sensitive']) {
            $data['is_offline_enabled'] = false;
        }

        $stored = $storeDocument($request->file('file'));

        TripDocument::query()->create([
            ...$data,
            ...$stored,
            'tour_plan_id' => $tour->id,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'The document was added to the vault.');
    }

    /**
     * Change a document's details.
     */
    public function update(
        TripDocumentRequest $request,
        TourPlan $tour,
        TripDocument $document,
    ): RedirectResponse {
        $this->authorize('update', $document);

        abort_unless($document->tour_plan_id === $tour->id, 404);

        $data = $request->documentData();

        // The sensitivity follows the category, always.
        $data['is_sensitive'] = in_array(
            $data['category'],
            TripDocument::SENSITIVE_CATEGORIES,
            true
        );

        if ($data['is_sensitive']) {
            $data['is_offline_enabled'] = false;
        }

        $document->update($data);

        return back()->with('success', 'The document was updated.');
    }

    /**
     * Remove a document from the vault.
     */
    public function destroy(TourPlan $tour, TripDocument $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        abort_unless($document->tour_plan_id === $tour->id, 404);

        $document->delete();

        return back()->with('success', 'The document was removed.');
    }

    /**
     * Send somebody the document.
     *
     * The file is on the private disk, so it has no URL of its own. This
     * route checks who is asking and streams the file. The
     * authorisation is re-checked on **every** download — a shared link
     * would be a shared passport.
     */
    public function download(TourPlan $tour, TripDocument $document): StreamedResponse
    {
        $this->authorize('download', $document);

        abort_unless($document->tour_plan_id === $tour->id, 404);

        // A row can outlive its file, so the disk is asked, not assumed.
        abort_unless($document->fileExists(), 404);

        $name = $document->original_name ?: 'document';

        return Storage::disk('private')->download(
            $document->path,
            // The name is only a label on the way out. It never becomes
            // part of a path.
            Str::ascii($name).'.'.pathinfo($document->path, PATHINFO_EXTENSION),
            ['Content-Type' => mime_content_type(Storage::disk('private')->path($document->path)) ?: 'application/octet-stream'],
        );
    }

    /**
     * Give somebody access to a document.
     *
     * The person has to be on the trip — a browser can send any id, so
     * the server checks every one of them against the people who are
     * actually on the trip.
     */
    public function share(Request $request, TourPlan $tour, TripDocument $document): RedirectResponse
    {
        $this->authorize('share', $document);

        abort_unless($document->tour_plan_id === $tour->id, 404);

        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1', 'max:30'],
            'user_ids.*' => ['integer'],
        ]);

        $wanted = collect($validated['user_ids'])->map(fn (mixed $id): int => (int) $id)->unique()->values();

        $onTrip = $this->members($tour)->pluck('id');

        // Only the people who are genuinely on the trip keep access.
        $granted = $wanted->intersect($onTrip)->values();

        if ($granted->isEmpty()) {
            return back()->with('error', 'Choose at least one person on the trip.');
        }

        DB::transaction(function () use ($document, $granted, $request): void {
            foreach ($granted as $userId) {
                $document->grants()->firstOrCreate([
                    'user_id' => $userId,
                ], [
                    'granted_by' => $request->user()->id,
                ]);
            }
        });

        return back()->with('success', 'The document was shared.');
    }

    /**
     * Take somebody's access away.
     */
    public function unshare(TourPlan $tour, TripDocument $document, User $user): RedirectResponse
    {
        $this->authorize('share', $document);

        abort_unless($document->tour_plan_id === $tour->id, 404);

        $document->grants()->where('user_id', $user->id)->delete();

        return back()->with('success', 'That person can no longer open the document.');
    }

    /**
     * The people who are on the trip: the owner, the co-planners and the
     * accepted travellers.
     *
     * @return Collection<int, User>
     */
    private function members(TourPlan $tour): Collection
    {
        $members = $tour->members()->get();

        $members->push($tour->user);

        foreach ($tour->planners as $planner) {
            $members->push($planner);
        }

        return $members->unique('id')->values();
    }
}
