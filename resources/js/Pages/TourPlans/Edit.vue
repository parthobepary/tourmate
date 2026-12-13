<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TourPlanForm from '@/Pages/TourPlans/Partials/TourPlanForm.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    tour: {
        type: Object,
        required: true,
    },
    statuses: {
        type: Array,
        default: () => [],
    },
    // The trip's existing sections, so the composer starts filled in.
    content: {
        type: Object,
        default: () => ({}),
    },
    // The people who may be given a job on the task list.
    planners: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head :title="`Edit ${tour.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Edit trip"
                description="Changes are visible to anyone who has this trip open."
            >
                <Link
                    :href="route('tours.show', tour.slug)"
                    class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-ink-muted hover:text-ink"
                >
                    View trip
                </Link>
            </PageHeader>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <Card>
                    <TourPlanForm
                        :tour="tour"
                        :statuses="statuses"
                        :content="content"
                        :planners="planners"
                        :submit-url="route('tours.update', tour.slug)"
                        method="patch"
                    />
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
