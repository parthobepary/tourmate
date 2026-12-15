<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TripMap from '@/Components/TripMap.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    tour: { type: Object, required: true },
    markers: { type: Array, default: () => [] },
    bounds: { type: Object, default: null },
    center: { type: Object, default: null },
    unplaced_count: { type: Number, default: 0 },
    total_count: { type: Number, default: 0 },
    nearby: { type: Array, default: () => [] },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

// Asking the provider where the trip's places are. It costs a call, so
// the button says so and the page does not do it on its own.
const enriching = ref(false);

function enrich() {
    if (enriching.value) {
        return;
    }

    enriching.value = true;

    router.post(
        route('tours.map.enrich', props.tour.slug),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => { enriching.value = false; },
        },
    );
}
</script>

<template>
    <Head :title="`Map — ${tour.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="`Map of ${tour.title}`"
                description="Where the places on this trip are. A place without a confirmed position is not pinned."
                width="max-w-5xl"
            >
                <a
                    :href="route('tours.show', tour.slug)"
                    class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                >
                    Back to the trip
                </a>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl page-gutter space-y-6">
                <!-- The map. -->
                <TripMap
                    :markers="markers"
                    :bounds="bounds"
                    :center="center"
                    :width="640"
                    :height="400"
                />

                <!-- The places that are not on the map, and the way to
                     fix that. -->
                <div
                    v-if="unplaced_count > 0"
                    class="rounded-lg border border-line bg-surface-card p-4"
                >
                    <h2 class="text-sm font-semibold text-ink">
                        {{ unplaced_count }} place{{ unplaced_count === 1 ? '' : 's' }} without a position
                    </h2>
                    <p class="mt-1 text-sm text-ink-muted">
                        These are on the trip's list, but nobody has confirmed where they are, so
                        they are not on the map. We would rather leave them off than put them in
                        the wrong place.
                    </p>

                    <button
                        v-if="isLoggedIn"
                        type="button"
                        class="mt-3 inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                        :disabled="enriching"
                        @click="enrich"
                    >
                        {{ enriching ? 'Looking them up…' : 'Look up their positions' }}
                    </button>
                </div>

                <!-- The list of what is on the map, so the map is not
                     the only way to read it. -->
                <div v-if="markers.length" class="rounded-lg border border-line bg-surface-card">
                    <h2 class="border-b border-line px-4 py-3 text-sm font-semibold text-ink">
                        On the map
                    </h2>
                    <ul class="divide-y divide-line">
                        <li
                            v-for="marker in markers"
                            :key="marker.id"
                            class="flex items-start gap-3 px-4 py-3"
                        >
                            <span
                                class="mt-1 size-3 shrink-0 rounded-full"
                                :class="marker.kind === 'stop' ? 'bg-violet-600' : 'bg-brand-600'"
                            />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-ink">{{ marker.title }}</p>
                                <p v-if="marker.note" class="mt-0.5 text-xs text-ink-muted">
                                    {{ marker.note }}
                                </p>
                            </div>
                            <span
                                v-if="marker.is_verified"
                                class="shrink-0 rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-medium text-success-700"
                            >
                                Position confirmed
                            </span>
                        </li>
                    </ul>
                </div>

                <!-- The emergency services near the trip, when they can
                     be sourced. A service nobody can point at is not
                     shown, because somebody in trouble will believe it. -->
                <div v-if="nearby.length" class="rounded-lg border border-line bg-surface-card">
                    <h2 class="border-b border-line px-4 py-3 text-sm font-semibold text-ink">
                        Emergency services nearby
                    </h2>
                    <ul class="divide-y divide-line">
                        <li
                            v-for="service in nearby"
                            :key="service.source_url + service.name"
                            class="px-4 py-3"
                        >
                            <p class="text-sm font-medium text-ink">{{ service.name }}</p>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                <span class="font-medium text-ink-muted">{{ service.kind_label }}</span>
                                <span v-if="service.address"> · {{ service.address }}</span>
                            </p>
                            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                <a
                                    v-if="service.phone"
                                    :href="`tel:${service.phone}`"
                                    class="font-medium text-brand-700 hover:underline"
                                >
                                    {{ service.phone }}
                                </a>
                                <a
                                    :href="service.source_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-ink-muted hover:underline"
                                >
                                    Source
                                </a>
                                <span class="text-ink-faint">From {{ service.provider }}</span>
                            </p>
                        </li>
                    </ul>
                </div>

                <!-- Nothing at all on the map. -->
                <EmptyState
                    v-if="markers.length === 0"
                    title="Nothing to map yet"
                    description="Add places to this trip and, once their positions are confirmed, they will appear here."
                >
                    <a
                        :href="route('tours.show', tour.slug)"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700"
                    >
                        Go to the trip
                    </a>
                </EmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
