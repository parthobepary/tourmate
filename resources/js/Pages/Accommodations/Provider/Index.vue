<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, Link } from '@inertiajs/vue3';

/**
 * The properties this account manages.
 *
 * A provider may edit their own listings and nothing else. They may
 * not approve a listing and they may not mark a price as checked —
 * that is a moderator's job, and the page says so.
 */
defineProps({
    providers: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="My properties" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="My properties"
                description="The hotels, resorts and homestays you look after. You can change your details and your listings — a moderator checks them before travellers see them."
                width="max-w-4xl"
            >
                <Link :href="route('accommodations.provider.create')" class="btn-primary">
                    Add a property
                </Link>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-4 page-gutter">
                <EmptyState
                    v-if="! providers.length"
                    title="No properties yet"
                    description="When you run a hotel, a resort or a homestay, add it here and we will check it before it appears in the search."
                />

                <div
                    v-else
                    class="space-y-3"
                >
                    <a
                        v-for="provider in providers"
                        :key="provider.id"
                        :href="route('accommodations.provider.show', provider.id)"
                        class="block rounded-card border border-line bg-surface-card p-4 transition-colors hover:bg-surface-sunken"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-ink">
                                    {{ provider.name }}
                                </h3>

                                <p class="mt-0.5 text-xs text-ink-muted">
                                    {{ provider.listings_count }}
                                    listing{{ provider.listings_count === 1 ? '' : 's' }}
                                </p>
                            </div>

                            <span
                                v-if="provider.is_verified"
                                class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-medium text-success-700"
                            >
                                {{ provider.freshness }}
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center rounded-full bg-surface-sunken px-2 py-0.5 text-[11px] font-medium text-ink-muted"
                            >
                                Not checked yet
                            </span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
