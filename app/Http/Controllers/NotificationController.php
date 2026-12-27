<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Support\NotificationPreferences;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The notification centre.
 *
 * **The rows are the truth.** The bell used to keep notifications in
 * the page only, so a refresh threw them away and a person who closed
 * the tab never found out. Every notification is written down when it
 * happens, and this page reads those rows.
 *
 * The rules:
 *
 * - **A person sees only their own.** Every query is scoped by the
 *   signed-in id, so a stranger's notification id is a 404 rather than
 *   somebody else's row.
 * - **Marking as read is per row or all of them.** There is no "mark
 *   somebody else's as read".
 * - **Turning a category off stops new ones.** It does not delete what
 *   has already been written — the history is still theirs.
 */
class NotificationController extends Controller
{
    /**
     * The list of notifications, newest first.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $notifications = AppNotification::query()
            ->forUser($user)
            ->with('actor:id,uuid,name,avatar')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotificationCount(),
            'categories' => AppNotification::categoryLabels(),
        ]);
    }

    /**
     * The newest notifications, as plain JSON.
     *
     * This is what the bell fetches. It is a **separate route** from
     * the page above, on purpose: the page answers with the whole
     * Inertia shell, which is a lot of markup to fetch for a badge
     * count, and mixing the two shapes on one route is how a bell ends
     * up reading `page.props` from a JSON body and showing nothing.
     */
    public function list(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = AppNotification::query()
            ->forUser($user)
            ->with('actor:id,uuid,name,avatar')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (AppNotification $notification): array => $notification->toListArray())
            ->all();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotificationCount(),
        ]);
    }

    /**
     * Mark one notification as read.
     */
    public function read(Request $request, AppNotification $notification): JsonResponse
    {
        // Somebody else's notification is not found — a 403 would tell
        // the reader that it is there.
        abort_unless($notification->user_id === $request->user()->id, 404);

        if ($notification->isUnread()) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'unread_count' => $request->user()->unreadNotificationCount(),
        ]);
    }

    /**
     * Mark everything as read.
     */
    public function readAll(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->notifications()
            ->unread()
            ->update(['read_at' => now()]);

        return response()->json([
            'ok' => true,
            'unread_count' => 0,
        ]);
    }

    /**
     * The person's notification settings.
     */
    public function preferences(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Notifications/Preferences', [
            'preferences' => NotificationPreferences::toArray($user),
            'categories' => AppNotification::categoryLabels(),
            'email_categories' => AppNotification::EMAIL_CATEGORIES,
        ]);
    }

    /**
     * Change the notification settings.
     *
     * The form sends one entry per category, holding the two channels.
     * A category that is not in the form at all is left at its default
     * rather than being turned off — a form that forgot a row should
     * not silently silence a category.
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'preferences' => ['nullable', 'array'],
            'preferences.*.in_app' => ['nullable', 'boolean'],
            'preferences.*.email' => ['nullable', 'boolean'],
        ]);

        $submitted = (array) ($validated['preferences'] ?? []);

        // Only the categories the app knows about are kept, and only the
        // ones the form actually carried are changed.
        $kept = [];

        foreach (NotificationPreferences::for($user) as $category => $channels) {
            $kept[$category] = array_key_exists($category, $submitted)
                ? [
                    'in_app' => (bool) ($submitted[$category]['in_app'] ?? true),
                    'email' => (bool) ($submitted[$category]['email'] ?? false),
                ]
                : $channels;
        }

        $user->update([
            'notification_preferences' => NotificationPreferences::clean($kept),
        ]);

        return back()->with('status', 'Your notification settings have been saved.');
    }
}
