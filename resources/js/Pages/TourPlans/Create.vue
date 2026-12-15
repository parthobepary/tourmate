<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TourPlanForm from '@/Pages/TourPlans/Partials/TourPlanForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    statuses: {
        type: Array,
        default: () => [],
    },
    // The currencies a trip may be priced in.
    currencies: {
        type: Array,
        default: () => ['BDT'],
    },
    // The budget headings a trip may be estimated under.
    categories: {
        type: Array,
        default: () => ['transport', 'accommodation', 'food', 'tickets', 'shopping', 'other'],
    },
    // How many of each currency's small unit make one whole one.
    scales: {
        type: Object,
        default: () => ({ BDT: 100 }),
    },
    // Who may find the trip, and what kind of trip it is.
    visibilities: {
        type: Array,
        default: () => [],
    },
    tripTypes: {
        type: Object,
        default: () => ({}),
    },
});
</script>

<template>
    <Head title="Post a trip" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Post a trip"
                description="Tell travellers where you're going, when, and roughly what it'll cost. You approve who joins."
                width="max-w-3xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl page-gutter">
                <Card>
                    <TourPlanForm
                        :statuses="statuses"
                        :currencies="currencies"
                        :categories="categories"
                        :scales="scales"
                        :visibilities="visibilities"
                        :trip-types="tripTypes"
                        :submit-url="route('tours.store')"
                    />
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
