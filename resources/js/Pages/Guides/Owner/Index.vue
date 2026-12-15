<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    guides: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="My guides" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="My guides"
                description="The listings you manage, and the requests travellers have sent you."
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-6 page-gutter">
                <div v-if="guides.length === 0">
                    <EmptyState
                        title="You are not listed yet"
                        description="A guide listing is created by a moderator, or you can ask to be added."
                    />
                </div>

                <ul v-else class="space-y-4">
                    <li
                        v-for="guide in guides"
                        :key="guide.id"
                        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <Link
                                    :href="route('guides.owner.show', guide.slug)"
                                    class="text-base font-semibold text-ink hover:text-brand-700"
                                >
                                    {{ guide.name }}
                                </Link>

                                <p class="mt-1 text-sm text-ink-muted">
                                    <template v-if="guide.is_approved">
                                        Listed · approved
                                        <template v-if="guide.approved_at">
                                            on {{ guide.approved_at }}
                                        </template>
                                    </template>

                                    <template v-else>
                                        Waiting for a moderator to approve the listing
                                    </template>
                                </p>

                                <p class="mt-1 text-xs text-ink-faint">
                                    <template v-if="guide.rate_verified">
                                        Rate checked
                                        <template v-if="guide.rate_verified_at">
                                            on {{ guide.rate_verified_at }}
                                        </template>
                                    </template>

                                    <template v-else>
                                        Rate not checked — it is not shown to travellers
                                    </template>
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <Link
                                    :href="route('guides.owner.show', guide.slug)"
                                    class="btn-secondary"
                                >
                                    Manage
                                </Link>

                                <Link
                                    :href="route('guides.show', guide.slug)"
                                    class="btn-ghost"
                                >
                                    View
                                </Link>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
