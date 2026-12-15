<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, router } from '@inertiajs/vue3';

/**
 * The shortlist, side by side.
 *
 * The comparison shows the same facts for every property, and shows
 * **nothing** for a price that has not been checked — a blank there is
 * honest, and a made-up number is not.
 */
const props = defineProps({
    tour: { type: Object, required: true },
    listings: { type: Array, default: () => [] },
});

const rows = [
    { key: 'type_label', label: 'Kind of place' },
    { key: 'locality', label: 'Where' },
    { key: 'capacity', label: 'Sleeps' },
    { key: 'rating', label: 'Rating' },
    { key: 'amenities', label: 'What it has' },
    { key: 'price', label: 'Price per night' },
];

function remove(shortlistId) {
    const listing = props.listings.find((entry) => entry.shortlist_id === shortlistId);

    if (! listing) {
        return;
    }

    router.delete(
        route('tours.accommodations.destroy', [props.tour.id, listing.id]),
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Compare places to stay" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Compare places to stay"
                :description="`The shortlist for ${tour.title}. A shortlist is not a booking — nothing here reserves a room.`"
                width="max-w-6xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <EmptyState
                    v-if="! listings.length"
                    title="Nothing to compare yet"
                    description="Add a few places to this trip's shortlist and they will line up here."
                >
                    <a
                        :href="route('accommodations.index')"
                        class="btn-primary"
                    >
                        Find a place to stay
                    </a>
                </EmptyState>

                <div
                    v-else
                    class="overflow-x-auto rounded-card border border-line bg-surface-card"
                >
                    <table class="min-w-full divide-y divide-line text-left text-sm">
                        <thead>
                            <tr>
                                <th
                                    scope="col"
                                    class="w-40 px-4 py-3 text-xs font-medium text-ink-faint"
                                >
                                    &nbsp;
                                </th>

                                <th
                                    v-for="listing in listings"
                                    :key="listing.id"
                                    scope="col"
                                    class="min-w-52 px-4 py-3 align-top"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <a
                                                :href="route('accommodations.show', listing.slug)"
                                                class="text-sm font-semibold text-ink hover:underline"
                                            >
                                                {{ listing.name }}
                                            </a>

                                            <span
                                                v-if="listing.is_sponsored"
                                                class="mt-1 inline-flex items-center rounded-full bg-warning-50 px-2 py-0.5 text-[11px] font-semibold text-warning-700"
                                            >
                                                Sponsored
                                            </span>
                                        </div>

                                        <button
                                            type="button"
                                            class="shrink-0 rounded-lg px-2 py-1 text-xs font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink"
                                            @click="remove(listing.shortlist_id)"
                                        >
                                            Remove
                                        </button>
                                    </div>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line">
                            <!-- The photo row. -->
                            <tr>
                                <th
                                    scope="row"
                                    class="px-4 py-3 text-xs font-medium text-ink-faint"
                                >
                                    Photo
                                </th>
                                <td
                                    v-for="listing in listings"
                                    :key="listing.id"
                                    class="px-4 py-3"
                                >
                                    <img
                                        v-if="listing.photo"
                                        :src="listing.photo"
                                        :alt="listing.name"
                                        class="aspect-video w-full max-w-48 rounded-lg object-cover"
                                        loading="lazy"
                                    >
                                    <span v-else class="text-xs text-ink-faint">
                                        No photo
                                    </span>
                                </td>
                            </tr>

                            <!-- The facts. -->
                            <tr
                                v-for="row in rows"
                                :key="row.key"
                            >
                                <th
                                    scope="row"
                                    class="px-4 py-3 text-xs font-medium text-ink-faint"
                                >
                                    {{ row.label }}
                                </th>
                                <td
                                    v-for="listing in listings"
                                    :key="listing.id"
                                    class="px-4 py-3 align-top"
                                >
                                    <!-- The price row is its own, because an
                                         unchecked price must show nothing
                                         rather than a dash. -->
                                    <template v-if="row.key === 'price'">
                                        <span
                                            v-if="listing.price"
                                            class="font-semibold text-ink"
                                        >
                                            {{ listing.price.price_min }} – {{ listing.price.price_max }}
                                        </span>
                                        <span
                                            v-else
                                            class="text-xs text-ink-faint"
                                        >
                                            Not checked
                                        </span>
                                    </template>

                                    <template v-else-if="row.key === 'amenities'">
                                        <ul
                                            v-if="listing.amenities?.length"
                                            class="flex flex-wrap gap-1.5"
                                        >
                                            <li
                                                v-for="amenity in listing.amenities"
                                                :key="amenity"
                                                class="rounded-full bg-surface-sunken px-2 py-0.5 text-[11px] text-ink-muted"
                                            >
                                                {{ amenity }}
                                            </li>
                                        </ul>
                                        <span v-else class="text-xs text-ink-faint">
                                            Not stated
                                        </span>
                                    </template>

                                    <template v-else-if="row.key === 'rating'">
                                        <template v-if="listing.rating_count > 0">
                                            {{ listing.rating.toFixed(1) }}
                                            <span class="text-ink-faint">({{ listing.rating_count }})</span>
                                        </template>
                                        <span v-else class="text-xs text-ink-faint">
                                            No reviews
                                        </span>
                                    </template>

                                    <template v-else-if="row.key === 'capacity'">
                                        {{ listing.capacity ?? '—' }}
                                    </template>

                                    <template v-else-if="row.key === 'locality'">
                                        {{ listing.locality ?? '—' }}
                                    </template>

                                    <template v-else>
                                        {{ listing[row.key] ?? '—' }}
                                    </template>
                                </td>
                            </tr>

                            <!-- The note the group left. -->
                            <tr>
                                <th
                                    scope="row"
                                    class="px-4 py-3 text-xs font-medium text-ink-faint"
                                >
                                    Group's note
                                </th>
                                <td
                                    v-for="listing in listings"
                                    :key="listing.id"
                                    class="px-4 py-3 align-top text-ink-muted"
                                >
                                    {{ listing.note || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="text-xs text-ink-muted">
                    Prices are shown only where a moderator has checked them. Availability is
                    not shown at all — we cannot see which nights are free, so please ask the
                    property directly.
                </p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
