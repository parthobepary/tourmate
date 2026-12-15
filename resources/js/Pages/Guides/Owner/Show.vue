<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import OwnerProfileForm from '@/Pages/Guides/Owner/Partials/OwnerProfileForm.vue';
import OwnerServices from '@/Pages/Guides/Owner/Partials/OwnerServices.vue';
import OwnerRequests from '@/Pages/Guides/Owner/Partials/OwnerRequests.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    guide: {
        type: Object,
        required: true,
    },
    requests: {
        type: Array,
        default: () => [],
    },
    services: {
        type: Array,
        default: () => [],
    },
    languages: {
        type: Object,
        default: () => ({}),
    },
    specialities: {
        type: Object,
        default: () => ({}),
    },
});
</script>

<template>
    <Head :title="`Manage ${guide.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="guide.name"
                description="Your listing, your services and the requests travellers have sent you."
                width="max-w-3xl"
            >
                <Link
                    :href="route('guides.show', guide.slug)"
                    class="btn-secondary"
                >
                    View the public page
                </Link>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl space-y-6 page-gutter">
                <!-- The state of the listing. The two things a guide
                     cannot do for themselves are said out loud, rather
                     than left for them to discover. -->
                <div
                    class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                Listing
                            </p>

                            <p class="mt-1 text-sm font-medium text-ink">
                                <template v-if="guide.is_approved">
                                    Approved and listed
                                </template>

                                <template v-else>
                                    Waiting for a moderator
                                </template>
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                Rate
                            </p>

                            <p class="mt-1 text-sm font-medium text-ink">
                                <template v-if="guide.rate_verified">
                                    Checked
                                    <template v-if="guide.rate_verified_at">
                                        on {{ guide.rate_verified_at }}
                                    </template>
                                </template>

                                <template v-else>
                                    Not checked — travellers cannot see it
                                </template>
                            </p>
                        </div>
                    </div>

                    <p class="mt-4 rounded-lg bg-surface-sunken p-3 text-xs text-ink-muted">
                        You approve your own listing and check your own
                        rate — a moderator does that. You can change
                        anything here at any time; a change to the rate
                        simply sends it back for another check.
                    </p>
                </div>

                <OwnerProfileForm
                    :guide="guide"
                    :languages="languages"
                    :specialities="specialities"
                />

                <OwnerServices :guide="guide" :services="services" />

                <OwnerRequests :guide="guide" :requests="requests" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
