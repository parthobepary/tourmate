<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The queue of reports, for a moderator.
 */
defineProps({
    reports: {
        type: Object,
        required: true,
    },
    statuses: {
        type: Array,
        default: () => [],
    },
    reasons: {
        type: Array,
        default: () => [],
    },
    // Which pile the queue is showing.
    status: {
        type: String,
        default: 'pending',
    },
});

const reasonLabels = {
    spam: 'Spam',
    harassment: 'Harassment',
    hate: 'Hate speech',
    sexual: 'Unwanted sexual content',
    false_information: 'False information',
    other: 'Something else',
};

const subjectLabels = {
    post: 'a post',
    comment: 'a comment',
    user: 'a person',
    trip: 'a trip',
};

const busy = ref(false);

/**
 * Show another pile of reports.
 *
 * The filter is a query string, so the server stays the source of
 * truth and the back button works.
 */
function showStatus(status) {
    router.get(
        route('moderation.reports'),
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
        route('moderation.reports.update', report.id),
        { status },
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Reports" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Reports"
                description="Content people have reported. Act on the ones that need it."
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-4 page-gutter">
                <ModerationNav />

                <!-- The piles. The queue opens on the reports that
                     still need a decision. -->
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

                <Card
                    v-for="report in reports.data"
                    :key="report.id"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">
                                Reported {{ subjectLabels[report.subject] ?? report.subject }}
                                — {{ reasonLabels[report.reason] ?? report.reason }}
                            </p>

                            <p class="mt-0.5 text-xs text-ink-muted">
                                Reported by {{ report.reporter?.name }},
                                {{ new Date(report.created_at).toLocaleString() }}
                            </p>
                        </div>

                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                            :class="report.status === 'pending'
                                ? 'bg-surface-sunken text-ink-muted ring-line'
                                : report.status === 'acted'
                                  ? 'bg-success-50 text-success-700 ring-success-100'
                                  : 'bg-surface-sunken text-ink-faint ring-line'"
                        >
                            {{ report.status }}
                        </span>
                    </div>

                    <!-- What was reported. -->
                    <div class="mt-4 space-y-3">
                        <div
                            v-if="report.post"
                            class="rounded-lg border border-line bg-surface-sunken p-3"
                        >
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                The post
                            </p>

                            <p class="mt-1 whitespace-pre-line text-sm text-ink">
                                {{ report.post.body }}
                            </p>

                            <p class="mt-2 text-xs text-ink-muted">
                                by {{ report.post.author?.name }}
                            </p>
                        </div>

                        <div
                            v-if="report.comment"
                            class="rounded-lg border border-line bg-surface-sunken p-3"
                        >
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                The comment
                            </p>

                            <p class="mt-1 whitespace-pre-line text-sm text-ink">
                                {{ report.comment.body }}
                            </p>

                            <p class="mt-2 text-xs text-ink-muted">
                                by {{ report.comment.author?.name }}
                            </p>
                        </div>

                        <div
                            v-if="report.reported_user"
                            class="flex items-center gap-2 rounded-lg border border-line bg-surface-sunken p-3"
                        >                            <UserAvatar
                                :url="report.reported_user.avatar_url"
                                :initials="report.reported_user.initials"
                                :name="report.reported_user.name"
                                size="sm"
                            />

                            <Link
                                :href="route('profile.show', report.reported_user.uuid)"
                                class="text-sm font-medium text-ink hover:underline"
                            >
                                {{ report.reported_user.name }}
                            </Link>
                        </div>

                        <!-- The trip that was reported. -->
                        <div
                            v-if="report.trip"
                            class="rounded-lg border border-line bg-surface-sunken p-3"
                        >
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                The trip
                            </p>

                            <Link
                                :href="route('tours.show', report.trip.slug)"
                                class="mt-1 block text-sm font-medium text-ink hover:underline"
                            >
                                {{ report.trip.title }}
                            </Link>

                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ report.trip.destination }}
                                <template v-if="report.trip.planner">
                                    · planned by {{ report.trip.planner.name }}
                                </template>
                            </p>
                        </div>

                        <p
                            v-if="report.note"
                            class="rounded-lg bg-surface-sunken p-3 text-sm text-ink-muted"
                        >
                            {{ report.note }}
                        </p>
                    </div>

                    <!-- What to do about it. -->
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
