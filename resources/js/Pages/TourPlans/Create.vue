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
});
</script>

<template>
    <Head title="Post a trip" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Post a trip"
                description="Tell travellers where you're going, when, and roughly what it'll cost. You approve who joins."
            />
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <Card>
                    <TourPlanForm
                        :statuses="statuses"
                        :submit-url="route('tours.store')"
                    />
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
