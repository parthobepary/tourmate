import { onBeforeUnmount, ref } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * The trip's offline bundle, held on this device.
 *
 * **The rule this composable works by: the cache holds a plan, never an
 * identity.**
 *
 * The server decides what may be cached — see `App\Support\OfflineBundle`
 * — and this composable stores exactly what it is given. It does not
 * decide what is safe to keep, because a client-side rule is a rule
 * somebody can forget to apply.
 *
 * The cache lives in `localStorage`, under a key that carries the
 * traveller's own id, so two people signed in on the same browser do
 * not share a cache.
 *
 * **A stale bundle is still shown.** A traveller in a hill town with no
 * signal needs the address of the guesthouse, and a plan from yesterday
 * beats no plan at all — but it is labelled with the time it was made,
 * so nobody acts on it believing it is today's.
 */

const CACHE_PREFIX = 'tourmate.offline.trip.';

export function useOfflineTrip(tour, options = {}) {
    // The bundle as it is held on this device.
    const bundle = ref(null);
    // Whether the device believes it has no signal.
    const isOffline = ref(typeof navigator !== 'undefined' ? ! navigator.onLine : false);
    // Whether the client is currently talking to the server.
    const isSyncing = ref(false);
    // The last message, for the page to show.
    const message = ref(null);

    const userId = options.userId ?? null;
    const cacheKey = CACHE_PREFIX + (userId ?? 'anonymous') + '.' + (tour?.slug ?? tour?.id ?? '');

    /**
     * The number of hours a bundle stays fresh. The server decides this
     * too — the value in the bundle is the server's, not ours.
     */
    const freshHours = ref(72);

    /**
     * Whether the held bundle has gone stale.
     *
     * A bundle with no expiry is not stale — it is simply not there.
     */
    const isStale = ref(false);

    /**
     * When the bundle was made, for the "last synced" label.
     */
    const syncedAt = ref(null);

    /**
     * Whether the device holds a bundle at all.
     */
    const hasBundle = ref(false);

    /**
     * Whether the bundle is behind the trip's own revision.
     *
     * The plan changed since the bundle was made. It is not wrong, but
     * it is not current either.
     */
    const isBehind = ref(false);

    function read() {
        try {
            const raw = window.localStorage.getItem(cacheKey);

            if (! raw) {
                return;
            }

            const stored = JSON.parse(raw);

            bundle.value = stored.bundle ?? null;
            syncedAt.value = stored.bundle?.generated_at ?? null;
            freshHours.value = stored.bundle?.expires_at
                ? Math.max(1, Math.round((new Date(stored.bundle.expires_at) - new Date(stored.bundle.generated_at)) / 3600000))
                : 72;
            hasBundle.value = bundle.value !== null;
            isStale.value = bundle.value?.expires_at
                ? new Date(bundle.value.expires_at) < new Date()
                : false;
        } catch (error) {
            // A corrupt cache is not worth a crash. It is thrown away
            // and the page carries on from the network.
            clear();
        }
    }

    function write(payload) {
        bundle.value = payload;
        syncedAt.value = payload?.generated_at ?? null;
        hasBundle.value = payload !== null;
        isStale.value = payload?.expires_at ? new Date(payload.expires_at) < new Date() : false;

        try {
            window.localStorage.setItem(cacheKey, JSON.stringify({ bundle: payload }));
        } catch (error) {
            // A full disk or a private-mode browser refuses to store.
            // The page still works from the network.
            message.value = 'This browser would not keep the offline copy.';
        }
    }

    /**
     * Throw the bundle away.
     *
     * This is what a sign-out does, and it is also what the page's
     * "clear offline copy" button does. The server's note of the bundle
     * goes too, so the next device does not inherit a "synced" claim
     * that is not true of it.
     */
    function clear({ notifyServer = true } = {}) {
        bundle.value = null;
        syncedAt.value = null;
        hasBundle.value = false;
        isStale.value = false;
        isBehind.value = false;

        try {
            window.localStorage.removeItem(cacheKey);
        } catch (error) {
            // Nothing to do — the cache was not there.
        }

        if (notifyServer && tour?.slug) {
            router.delete(route('tours.offline.destroy', tour.slug), {
                preserveScroll: true,
                preserveState: true,
                onError: () => {
                    // The local copy is already gone, which is the part
                    // that matters for privacy.
                },
            });
        }
    }

    /**
     * Fetch the bundle and keep it.
     *
     * The server sends only what may be cached, so nothing is filtered
     * here — the sensitive documents are not in the response to begin
     * with.
     */
    async function sync() {
        if (! tour?.slug) {
            return;
        }

        isSyncing.value = true;

        try {
            const response = await fetch(route('tours.offline.show', tour.slug), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                return;
            }

            const payload = await response.json();

            write(payload);

            // Tell the server when this bundle was made and when it goes
            // stale. The server decides the expiry — the client is not
            // trusted with a timer.
            await fetch(route('tours.offline.sync', tour.slug), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ revision: payload.revision }),
            });
        } catch (error) {
            // Offline, or the request failed. The held bundle stays
            // as it is — it is the whole point of having one.
            message.value = 'Could not refresh the offline copy.';
        } finally {
            isSyncing.value = false;
        }
    }

    /**
     * Whether the bundle on this device is behind the plan.
     */
    async function checkStatus() {
        if (! tour?.slug || ! hasBundle.value) {
            return;
        }

        try {
            const response = await fetch(route('tours.offline.status', tour.slug), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                return;
            }

            const status = await response.json();

            isBehind.value = status.is_behind === true;
        } catch (error) {
            // No signal. The bundle is still whatever it was.
        }
    }

    function handleOnline() {
        isOffline.value = false;
        sync();
    }

    function handleOffline() {
        isOffline.value = true;
    }

    read();

    if (typeof window !== 'undefined') {
        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);
    }

    onBeforeUnmount(() => {
        if (typeof window !== 'undefined') {
            window.removeEventListener('online', handleOnline);
            window.removeEventListener('offline', handleOffline);
        }
    });

    return {
        bundle,
        isOffline,
        isSyncing,
        isStale,
        isBehind,
        hasBundle,
        syncedAt,
        freshHours,
        message,
        sync,
        clear,
        checkStatus,
    };
}
