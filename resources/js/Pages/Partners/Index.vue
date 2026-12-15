<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import PartnerFilters from '@/Pages/Partners/Partials/PartnerFilters.vue';
import PartnerGrid from '@/Pages/Partners/Partials/PartnerGrid.vue';
import { usePartnerFilters } from '@/Composables/usePartnerFilters';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, toRef } from 'vue';

const props = defineProps({
    travellers: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    travelStyles: {
        type: Object,
        default: () => ({}),
    },
    paces: {
        type: Object,
        default: () => ({}),
    },
    interests: {
        type: Array,
        default: () => [],
    },
    cities: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const { query, hasFilters, apply, set, setNow, reset } = usePartnerFilters(
    toRef(props, 'filters'),
);
</script>

<template>
    <Head title="Find a travel partner" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Find a travel partner"
                description="Travellers who have said how they like to travel, and are open to joining one."
                width="max-w-6xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <PartnerFilters
                    :filters="filters"
                    :travel-styles="travelStyles"
                    :paces="paces"
                    :interests="interests"
                    :cities="cities"
                    :query="query"
                    :has-filters="hasFilters"
                    @apply="apply"
                    @set="set"
                    @set-now="setNow"
                    @reset="reset"
                />

                <PartnerGrid :travellers="travellers" />
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <PageHeader
                    title="Find a travel partner"
                    description="Travellers who have said how they like to travel, and are open to joining one."
                />

                <PartnerFilters
                    :filters="filters"
                    :travel-styles="travelStyles"
                    :paces="paces"
                    :interests="interests"
                    :cities="cities"
                    :query="query"
                    :has-filters="hasFilters"
                    @apply="apply"
                    @set="set"
                    @set-now="setNow"
                    @reset="reset"
                />

                <PartnerGrid :travellers="travellers" />
            </div>
        </div>
    </div>
</template>
