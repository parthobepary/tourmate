<?php

namespace App\Support;

use App\Models\TourPlan;
use App\Models\TripDocument;
use App\Models\TripOfflineBundle;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * What may be cached for offline use, and for how long.
 *
 * **The rule this class exists to keep: the offline cache holds
 * itinerary and plans, never identity.**
 *
 * A traveller in a hill town with no signal needs the address of the
 * guesthouse, the time of the bus and the list of what to pack. Those
 * are the things the cache is for. A passport scan is not — it proves
 * who somebody is, it is useful to nobody but the border officer, and a
 * phone left in a bag is a phone somebody else can pick up.
 *
 * So the rule is enforced in **one place**, here, and the client only
 * ever receives what this class decided. A client that asks for
 * everything gets everything except the sensitive documents.
 */
final class OfflineBundle
{
    /**
     * How long a cached bundle stays fresh, in hours.
     *
     * After this the bundle is **stale**: it is still shown, because a
     * stale plan is better than no plan, but it is labelled, with the
     * time it was made, so nobody acts on it believing it is today's.
     */
    public const FRESH_HOURS = 72;

    /**
     * The itinerary and the plan, as the client may hold them.
     *
     * Only what a traveller would need with no signal: where they are
     * going, when, what is on, and what the group is doing.
     *
     * @return array<string, mixed>
     */
    public static function payload(TourPlan $tour, User $user): array
    {
        $tour->loadMissing(['itineraryDays', 'places', 'tasks', 'checklistItems']);

        $documents = TripDocument::query()
            ->where('tour_plan_id', $tour->id)
            ->where('is_sensitive', false)
            ->where('is_offline_enabled', true)
            ->get(['id', 'title', 'label', 'category', 'original_name', 'size', 'mime_type']);

        return [
            'revision' => static::revision($tour),
            'generated_at' => now()->toIso8601String(),
            'expires_at' => now()->addHours(self::FRESH_HOURS)->toIso8601String(),
            'trip' => [
                'id' => $tour->id,
                'slug' => $tour->slug,
                'title' => $tour->title,
                'destination' => $tour->destination,
                'start_date' => $tour->start_date?->toDateString(),
                'end_date' => $tour->end_date?->toDateString(),
            ],
            'itinerary' => $tour->itineraryDays
                ->map(fn ($day): array => [
                    'id' => $day->id,
                    'day_number' => $day->day_number,
                    'title' => $day->title,
                    'description' => $day->description,
                    'place' => $day->place,
                ])->all(),
            'places' => $tour->places
                ->map(fn ($place): array => [
                    'id' => $place->id,
                    'name' => $place->name,
                    'note' => $place->note,
                ])->all(),
            'tasks' => $tour->tasks
                ->map(fn ($task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'note' => $task->note,
                    'is_done' => (bool) $task->is_done,
                    'due_date' => $task->due_date?->toDateString(),
                ])->all(),
            'checklist' => $tour->checklistItems
                ->map(fn ($item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'note' => $item->note,
                    'is_done' => (bool) $item->is_done,
                ])->all(),
            // The documents the traveller has asked to have offline, and
            // **only** the non-sensitive ones. The list carries the
            // metadata, never the file — the file is fetched through
            // the authorised download route when there is a signal.
            'documents' => $documents
                ->map(fn (TripDocument $document): array => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'label' => $document->label,
                    'category' => $document->category,
                    'original_name' => $document->original_name,
                    'size' => (int) $document->size,
                    'mime_type' => $document->mime_type,
                ])->all(),
            // The number of sensitive documents that were left out, so
            // the page can say so rather than quietly showing a shorter
            // list.
            'withheld_document_count' => TripDocument::query()
                ->where('tour_plan_id', $tour->id)
                ->where('is_sensitive', true)
                ->count(),
        ];
    }

    /**
     * The revision of the trip's plan.
     *
     * It changes whenever the trip's content changes, so the client
     * can tell a fresh bundle from a stale one without asking the
     * server for the whole thing again.
     */
    public static function revision(TourPlan $tour): string
    {
        $latest = $tour->updated_at?->getTimestamp() ?? 0;

        $documents = TripDocument::query()
            ->where('tour_plan_id', $tour->id)
            ->max('updated_at');

        $documentTime = $documents !== null
            ? Carbon::parse($documents)->getTimestamp()
            : 0;

        return substr(hash('sha256', $tour->id.'|'.max($latest, $documentTime)), 0, 16);
    }

    /**
     * Record that the client has a bundle, and when it goes stale.
     */
    public static function record(TourPlan $tour, User $user, ?string $revision = null): TripOfflineBundle
    {
        return TripOfflineBundle::query()->updateOrCreate(
            [
                'tour_plan_id' => $tour->id,
                'user_id' => $user->id,
            ],
            [
                'revision' => $revision ?? static::revision($tour),
                'synced_at' => now(),
                'expires_at' => now()->addHours(self::FRESH_HOURS),
            ],
        );
    }

    /**
     * Forget the bundle. This is what a sign-out does.
     *
     * The server's note of the bundle goes, so the next device does not
     * inherit a "synced" claim that is not true of it.
     */
    public static function forget(TourPlan $tour, User $user): void
    {
        TripOfflineBundle::query()
            ->where('tour_plan_id', $tour->id)
            ->where('user_id', $user->id)
            ->delete();
    }
}
