import { computed, unref } from 'vue';

/**
 * Orders the inbox and groups the rooms into the sections the page shows.
 *
 * The order is derived rather than stored, so a room moves to the top the
 * moment a new message arrives. Sorting a reactive array in place is a Vue
 * footgun — every read and write goes through the proxy — so the sort
 * happens on a copy and the source is never touched.
 *
 * A room with unread messages is pulled out of its day bucket and into
 * its own "Unread" section, because that is the one room the traveller
 * actually wants to see first.
 *
 * @param {import('vue').Ref<Array<object>>} rooms The inbox rooms.
 * @param {import('vue').Ref<string>|string} query The search text.
 */
export function useChatGroups(rooms, query = '') {
    const sortedRooms = computed(() =>
        [...rooms.value].sort((a, b) => {
            const aTime = a.last_message_at ? Date.parse(a.last_message_at) : 0;
            const bTime = b.last_message_at ? Date.parse(b.last_message_at) : 0;

            if (aTime !== bTime) {
                return bTime - aTime;
            }

            // Two rooms with no activity at all. The higher id is the
            // newer one.
            return (b.id ?? 0) - (a.id ?? 0);
        }),
    );

    /**
     * The rooms that match the search text.
     *
     * A room matches on its name or on its last message, so searching for
     * a word somebody said finds the conversation it was said in.
     */
    const matchingRooms = computed(() => {
        const needle = String(unref(query) ?? '').trim().toLowerCase();

        if (needle === '') {
            return sortedRooms.value;
        }

        return sortedRooms.value.filter((room) => {
            const name = (room.name ?? '').toLowerCase();
            const preview = (room.last_message ?? '').toLowerCase();

            return name.includes(needle) || preview.includes(needle);
        });
    });

    const groups = computed(() => {
        const now = new Date();
        const startOfToday = new Date(
            now.getFullYear(),
            now.getMonth(),
            now.getDate(),
        ).getTime();

        const startOfYesterday = startOfToday - 24 * 60 * 60 * 1000;

        const buckets = [
            { label: 'Unread', key: 'unread', rooms: [] },
            { label: 'Today', key: 'today', rooms: [] },
            { label: 'Yesterday', key: 'yesterday', rooms: [] },
            { label: 'Earlier', key: 'earlier', rooms: [] },
        ];

        for (const room of matchingRooms.value) {
            // An unread room goes to the top, whichever day it belongs to.
            if ((room.unread_count ?? 0) > 0) {
                buckets[0].rooms.push(room);
                continue;
            }

            const time = room.last_message_at
                ? Date.parse(room.last_message_at)
                : 0;

            if (time >= startOfToday) {
                buckets[1].rooms.push(room);
            } else if (time >= startOfYesterday) {
                buckets[2].rooms.push(room);
            } else {
                buckets[3].rooms.push(room);
            }
        }

        // A group with nothing in it is not shown at all.
        return buckets.filter((bucket) => bucket.rooms.length > 0);
    });

    /**
     * The unread messages across the rooms on screen.
     *
     * This counts the matching rooms rather than every room, so the
     * number in the header agrees with the badges in the Unread section
     * while a search is running.
     */
    const unreadTotal = computed(() =>
        matchingRooms.value.reduce(
            (total, room) => total + (room.unread_count ?? 0),
            0,
        ),
    );

    return { matchingRooms, groups, unreadTotal };
}
