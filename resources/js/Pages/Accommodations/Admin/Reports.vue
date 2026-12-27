<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The queue of reports about listings.
 *
 * A traveller may report a listing whose price is wrong, whose details
 * have gone out of date, or which should not be here at all. The
 * report lands here, and the moderator decides what to do.
 */
const props = defineProps({
    reports: { type: Object, required: true },
    status: { type: String, default: 'pending' },
    statuses: { type: Array, default: () => [] },
});

const busy = ref(null);
const resolutions = ref({});

function showStatus(status) {
    router.get(
        route('moderation.accommodation-reports.index'),
        { status },
        { preserveScroll: true, preserveState: true },
    );
}

function resolve(report, status) {
    if (busy.value) {
        return;
    }

    busy.value = report.id;

    router.patch(
        route('moderation.accommodation-reports.update', report.id),
        {
            status,
            resolution: resolutions.value[report.id] ?? null,
        },
        {
            preserveScroll: true,
            onFinish: () => { busy.value = null; },
        },
    );
}
</script>

<template>
    <Head title="Accommodation reports" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Accommodation reports"
                description="Places travellers have told us about. Act on the ones that need it."
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-5 page-gutter">
                <ModerationNav />

                <!-- The piles. -->
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="option in statuses"
                        :key="option"
                        type="button"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium capitalize transition-colors"
                        :class="status === option
                            ? 'bg-brand-600 text-white'
                            : 'bg-surface-card text-ink-muted ring-line hover:bg-surface-sunken hover:text-ink'"
                        :aria-pressed="status === option"
                        @click="showStatus(option)"
                    >
                        {{ option }}
                    </button>
                </div>

                <EmptyState
                    v-if="! reports.data.length"
                    title="Nothing in this pile"
                    description="No traveller has reported a place for this reason."
                />

                <article
                    v-for="report in reports.data"
                    :key="report.id"
                    class="rounded-card border border-line bg-surface-card p-4"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-ink">
                                {{ report.listing_name ?? 'A listing that has been removed' }}
                            </h3>

                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ report.reason_label }}
                                <span v-if="report.reporter" class="text-ink-faint">
                                    · reported by {{ report.reporter.name }}
                                </span>
                            </p>
                        </div>

                        <span class="inline-flex items-center rounded-full bg-surface-sunken px-2 py-0.5 text-[11px] font-medium capitalize text-ink-muted">
                            {{ report.status }}
                        </span>
                    </div>

                    <p
                        v-if="report.note"
                        class="mt-3 rounded-lg bg-surface-sunken px-3 py-2 text-sm text-ink"
                    >
                        {{ report.note }}
                    </p>

                    <p
                        v-if="report.resolution"
                        class="mt-2 text-xs text-ink-muted"
                    >
                        <span class="font-medium">What was done:</span>
                        {{ report.resolution }}
                    </p>

                    <!-- What the moderator did about it. -->
                    <div
                        v-if="status === 'pending'"
                        class="mt-4 border-t border-line pt-3"
                    >
                        <label
                            :for="`resolution-${report.id}`"
                            class="block text-xs font-medium text-ink-muted"
                        >
                            What did you do? (optional)
                        </label>

                        <input
                            :id="`resolution-${report.id}`"
                            v-model="resolutions[report.id]"
                            type="text"
                            placeholder="Took the listing down — the price was wrong"
                            class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                        >

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-3 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                                :disabled="busy === report.id"
                                @click="resolve(report, 'acted')"
                            >
                                Acted on it
                            </button>

                            <button
                                type="button"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken disabled:opacity-60"
                                :disabled="busy === report.id"
                                @click="resolve(report, 'dismissed')"
                            >
                                Nothing wrong
                            </button>
                        </div>
                    </div>

                    <a
                        v-if="report.listing_slug"
                        :href="route('accommodations.show', report.listing_slug)"
                        class="mt-3 inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:underline"
                    >
                        Open the listing
                    </a>
                </article>

                <!-- The pagination. -->
                <nav
                    v-if="reports.meta?.links?.length"
                    class="flex flex-wrap gap-1"
                    aria-label="Pagination"
                >
                    <component
                        :is="link.url ? 'a' : 'span'"
                        v-for="(link, index) in reports.meta.links"
                        :key="index"
                        :href="link.url ?? undefined"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm"
                        :class="link.active
                            ? 'bg-brand-600 text-white'
                            : (link.url
                                ? 'bg-surface-card text-ink-muted ring-line hover:bg-surface-sunken'
                                : 'bg-surface-card text-ink-faint')"
                        v-html="link.label"
                    />
                </nav>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
