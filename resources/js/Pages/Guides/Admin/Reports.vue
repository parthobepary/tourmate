<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The reports about guides, for a moderator.
 *
 * A **listing report** and a **dispute** are different things and are
 * kept apart: one says the listing should not be there, the other says
 * a job that was agreed did not happen.
 */
defineProps({
    reports: {
        type: Object,
        required: true,
    },
    status: {
        type: String,
        default: 'pending',
    },
    statuses: {
        type: Array,
        default: () => [],
    },
    reasons: {
        type: Object,
        default: () => ({}),
    },
    kinds: {
        type: Object,
        default: () => ({}),
    },
});

const busy = ref(false);

function showStatus(status) {
    router.get(
        route('moderation.guide-reports.index'),
        { status },
        { preserveScroll: true, preserveState: true },
    );
}

function resolve(report, status) {
    if (busy.value) {
        return;
    }

    busy.value = true;

    router.patch(
        route('moderation.guide-reports.update', report.id),
        { status },
        {
            preserveScroll: true,
            onFinish: () => { busy.value = false; },
        },
    );
}
</script>

<template>
    <Head title="Guide reports" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Guide reports"
                description="Reports about a guide's listing, and disputes about a job that went wrong."
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-4 page-gutter">
                <ModerationNav />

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

                <p
                    v-if="reports.data.length === 0"
                    class="rounded-card border border-line bg-surface-card p-8 text-center text-sm text-ink-muted"
                >
                    <template v-if="status === 'pending'">
                        Nothing has been reported.
                    </template>

                    <template v-else>
                        Nothing here.
                    </template>
                </p>

                <Card v-for="report in reports.data" :key="report.id">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">
                                {{ report.guide?.name ?? 'A guide' }}
                                — {{ reasons[report.reason] ?? report.reason }}
                            </p>

                            <p class="mt-0.5 text-xs text-ink-muted">
                                <template v-if="report.kind === 'dispute'">
                                    A dispute about a job
                                </template>

                                <template v-else>
                                    About the listing
                                </template>

                                · reported by {{ report.reporter?.name ?? 'a traveller' }},
                                {{ new Date(report.created_at).toLocaleString() }}
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                            :class="report.status === 'pending'
                                ? 'bg-surface-sunken text-ink-muted ring-line'
                                : report.status === 'acted'
                                  ? 'bg-success-50 text-success-700 ring-success-100'
                                  : 'bg-surface-sunken text-ink-faint ring-line'"
                        >
                            {{ report.status }}
                        </span>
                    </div>

                    <p
                        v-if="report.note"
                        class="mt-4 rounded-lg bg-surface-sunken p-3 text-sm text-ink-muted"
                    >
                        {{ report.note }}
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                        <button
                            type="button"
                            class="btn-secondary"
                            :disabled="busy || report.status === 'acted'"
                            @click="resolve(report, 'acted')"
                        >
                            Mark as acted on
                        </button>

                        <button
                            type="button"
                            class="btn-secondary"
                            :disabled="busy || report.status === 'dismissed'"
                            @click="resolve(report, 'dismissed')"
                        >
                            Dismiss
                        </button>
                    </div>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
