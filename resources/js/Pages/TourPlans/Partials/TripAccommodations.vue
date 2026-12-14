<script setup>
import Card from '@/Components/Card.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The places the group is considering staying at.
 *
 * **A shortlist is not a booking.** Nothing on this list reserves a
 * room, and the page says so in as many words — the app has no way of
 * knowing which nights are free.
 */
const props = defineProps({
    // The shortlist rows, each carrying the listing's own shape.
    accommodations: { type: Array, default: () => [] },
    // Only a planner may change the shortlist.
    canEdit: { type: Boolean, default: false },
    // The trip's id, for the routes.
    tourId: { type: Number, default: null },
    tourSlug: { type: String, default: '' },
});

const removing = ref(null);

function remove(listing) {
    if (removing.value || ! props.tourId) {
        return;
    }

    removing.value = listing.id;

    router.delete(
        route('tours.accommodations.destroy', [props.tourId, listing.id]),
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => { removing.value = null; },
        },
    );
}
</script>

<template>
    <Card>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="section-title">Where to stay</h2>

                <p class="mt-1 text-sm text-ink-muted">
                    The places the group is thinking about. A shortlist is not a
                    booking — nothing here reserves a room.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link
                    v-if="accommodations.length"
                    :href="route('tours.accommodations.compare', tourSlug)"
                    class="btn-secondary"
                >
                    Compare
                </Link>

                <Link
                    :href="route('accommodations.index', { destination: undefined })"
                    class="btn-secondary"
                >
                    Find a place
                </Link>
            </div>
        </div>

        <ul
            v-if="accommodations.length"
            class="mt-4 space-y-3"
        >
            <li
                v-for="entry in accommodations"
                :key="entry.id"
                class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-line p-3"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            :href="route('accommodations.show', entry.slug)"
                            class="text-sm font-semibold text-ink hover:underline"
                        >
                            {{ entry.name }}
                        </a>

                        <span
                            v-if="entry.is_sponsored"
                            class="inline-flex items-center rounded-full bg-warning-50 px-2 py-0.5 text-[11px] font-semibold text-warning-700"
                        >
                            Sponsored
                        </span>
                    </div>

                    <p class="mt-0.5 text-xs text-ink-muted">
                        {{ entry.type_label }}
                        <template v-if="entry.locality">
                            · {{ entry.locality }}
                        </template>
                        <template v-if="entry.capacity">
                            · sleeps {{ entry.capacity }}
                        </template>
                    </p>

                    <p class="mt-1 text-xs">
                        <span
                            v-if="entry.price"
                            class="font-medium text-ink"
                        >
                            {{ entry.price.price_min }} – {{ entry.price.price_max }}
                        </span>
                        <span v-else class="text-ink-faint">
                            Price not checked yet
                        </span>
                    </p>

                    <p
                        v-if="entry.note"
                        class="mt-1 text-xs text-ink-muted"
                    >
                        {{ entry.note }}
                    </p>
                </div>

                <button
                    v-if="canEdit"
                    type="button"
                    class="shrink-0 rounded-lg px-2.5 py-1.5 text-xs font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink disabled:opacity-60"
                    :disabled="removing === entry.id"
                    @click="remove(entry)"
                >
                    Remove
                </button>
            </li>
        </ul>

        <p
            v-else
            class="mt-4 rounded-lg bg-surface-sunken px-3 py-3 text-sm text-ink-muted"
        >
            Nothing on the shortlist yet. Find a place and add it — the whole group
            will see it here.
        </p>
    </Card>
</template>
