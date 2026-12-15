<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    requests: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="My guide requests" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="My guide requests"
                description="The guides you have asked, and what they have said."
                width="max-w-3xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl space-y-6 page-gutter">
                <div v-if="requests.length === 0">
                    <EmptyState
                        title="You have not asked a guide yet"
                        description="Find a guide and send them a request — it is not a booking, nothing is charged."
                    >
                        <Link
                            :href="route('guides.index')"
                            class="btn-primary mt-2"
                        >
                            Find a guide
                        </Link>
                    </EmptyState>
                </div>

                <ul v-else class="space-y-4">
                    <li
                        v-for="request in requests"
                        :key="request.id"
                        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <Link
                                    :href="route('guides.show', request.guide?.slug)"
                                    class="text-base font-semibold text-ink hover:text-brand-700"
                                >
                                    {{ request.guide?.name ?? 'A guide' }}
                                </Link>

                                <p class="mt-0.5 text-xs text-ink-muted">
                                    <template v-if="request.service">
                                        {{ request.service }}
                                    </template>

                                    <template v-if="request.travel_date">
                                        · {{ request.travel_date }}
                                    </template>

                                    <template v-if="request.party_size > 1">
                                        · {{ request.party_size }} people
                                    </template>
                                </p>
                            </div>

                            <span
                                class="pill shrink-0"
                                :class="{
                                    'bg-amber-50 text-amber-700 ring-amber-100': request.status === 'requested',
                                    'bg-success-50 text-success-700 ring-success-100': request.status === 'accepted',
                                    'bg-danger-50 text-danger-700 ring-danger-100': request.status === 'declined',
                                    'bg-surface-sunken text-ink-muted ring-line': request.status === 'completed',
                                    'bg-surface-sunken text-ink-muted ring-line': request.status === 'cancelled',
                                }"
                            >
                                {{ request.status_label }}
                            </span>
                        </div>

                        <p
                            v-if="request.response"
                            class="mt-3 rounded-lg bg-surface-sunken p-3 text-sm text-ink-muted"
                        >
                            {{ request.response }}
                        </p>

                        <div class="mt-4 flex items-center gap-3">
                            <Link
                                :href="route('guides.requests.show', request.id)"
                                class="btn-secondary"
                            >
                                See the details
                            </Link>

                            <template v-if="request.has_review">
                                <span class="text-xs text-ink-muted">
                                    You have reviewed this
                                </span>
                            </template>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
