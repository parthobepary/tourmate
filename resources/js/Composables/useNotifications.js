import { onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

// The list is shared and outlives a page, so moving around the app does
// not empty the bell and ask for everything again each time.
const notifications = ref([]);
const unreadCount = ref(0);
const STALE_AFTER = 30_000;
let loadedFor = null;
let loadedAt = 0;

/**
 * The person's notifications, read from the server.
 *
 * **The rows are the truth.** This used to be a list held in the page:
 * a refresh threw it away, and a person who closed the tab never found
 * out that their application had been accepted. Now the list is written
 * down when the thing happens, and this composable reads those rows.
 *
 * The websocket is an **addition**, not the source. A browser that was
 * asleep, or one where the websocket never connected, still sees
 * everything once the page loads.
 *
 * @returns {{notifications: import('vue').Ref<Array>, unreadCount: import('vue').Ref<number>, refresh: Function, markRead: Function, markAllRead: Function}}
 */
export function useNotifications() {
    let channel = null;

    /**
     * Ask the server for the newest notifications.
     *
     * The endpoint returns the list and the unread count together, so
     * the two cannot drift apart.
     */
    async function refresh() {
        try {
            const response = await fetch('/notifications/list', {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (! response.ok) {
                return;
            }

            const payload = await response.json();

            notifications.value = payload.notifications ?? [];
            unreadCount.value = payload.unread_count ?? 0;
            loadedAt = Date.now();
        } catch {
            // A failed refresh leaves whatever is on screen alone. The
            // page still works; it is just a moment old.
        }
    }

    /**
     * Mark one notification as read.
     */
    async function markRead(id) {
        const notification = notifications.value.find(
            (entry) => entry.id === id,
        );

        if (! notification || notification.is_read) {
            return;
        }

        notification.is_read = true;
        unreadCount.value = Math.max(0, unreadCount.value - 1);

        try {
            await fetch(`/notifications/${id}/read`, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
        } catch {
            // The row stays marked on screen; the server catches up
            // the next time the page loads.
        }
    }

    /**
     * Mark everything as read.
     */
    async function markAllRead() {
        notifications.value.forEach((notification) => {
            notification.is_read = true;
        });

        unreadCount.value = 0;

        try {
            await fetch('/notifications/read-all', {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
        } catch {
            // As above.
        }
    }

    onMounted(() => {
        const userId = usePage().props.auth?.user?.id;

        // Somebody else signed in on this tab: nothing of the last
        // person's is kept.
        if (loadedFor !== userId) {
            loadedFor = userId;
            loadedAt = 0;
            notifications.value = [];
            unreadCount.value = 0;
        }

        if (userId && Date.now() - loadedAt > STALE_AFTER) {
            refresh();
        }

        if (! window.Echo || ! userId) {
            return;
        }

        // The name has to match the channel the server broadcasts on.
        channel = window.Echo.private(`App.Models.User.${userId}`);

        // One event, not one per kind of thing. The row is written down
        // in one place, and the bell does not care which thing it came
        // from.
        channel.listen('.notification.created', (payload) => {
            const incoming = payload?.notification;

            if (! incoming) {
                return;
            }

            // A row the list already has is not added twice.
            if (
                notifications.value.some(
                    (notification) => notification.id === incoming.id,
                )
            ) {
                return;
            }

            notifications.value = [incoming, ...notifications.value].slice(0, 50);

            unreadCount.value = payload?.unread_count ?? unreadCount.value + 1;
        });
    });

    onBeforeUnmount(() => {
        if (channel) {
            channel.stopListening('.notification.created');

            channel = null;
        }
    });

    return { notifications, unreadCount, refresh, markRead, markAllRead };
}
