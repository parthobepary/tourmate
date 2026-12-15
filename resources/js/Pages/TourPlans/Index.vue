<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PostTripButton from '@/Components/PostTripButton.vue';
import PublicNav from '@/Components/PublicNav.vue';
import BrowseTrips from '@/Pages/TourPlans/Partials/BrowseTrips.vue';
import TourFilters from '@/Pages/TourPlans/Partials/TourFilters.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    trips: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    destinations: {
        type: Array,
        default: () => [],
    },
    // The kinds of trip, for the filter.
    tripTypes: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
</script>

<template>
    <Head title="Browse trips" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Browse trips"
                description="Trips people have planned and are taking applicants for."
                width="max-w-6xl"
            >
                <PostTripButton />
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <TourFilters
                    :filters="filters"
                    :destinations="destinations"
                    :trip-types="tripTypes"
                />

                <BrowseTrips
                    :trips="trips"
                    :filters="filters"
                />
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <PageHeader
                    title="Open trips"
                    description="Trips people have planned and are taking applicants for."
                >
                    <PostTripButton compact />
                </PageHeader>

                <TourFilters
                    :filters="filters"
                    :destinations="destinations"
                    :trip-types="tripTypes"
                />

                <BrowseTrips
                    :trips="trips"
                    :filters="filters"
                />
            </div>
        </div>
    </div>
</template>
