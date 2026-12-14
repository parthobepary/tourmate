<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PostTripButton from '@/Components/PostTripButton.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import TourPlanCard from '@/Pages/TourPlans/Partials/TourPlanCard.vue';
import { hasActiveFilters } from '@/Composables/useTourFilters';
import { computed } from 'vue';

const props = defineProps({
    trips: {
        type: Object,
        required: true,
    },
    // The filters that produced this list, so the empty state can tell
    // "nothing matches" apart from "nothing has been posted".
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const hasFilters = computed(() => hasActiveFilters(props.filters));
</script>

<template>
    <div class="space-y-6">
        <EmptyState
            v-if="trips.data.length === 0"
            :title="hasFilters ? 'No trips match those filters' : 'No open trips yet'"
            :description="
                hasFilters
                    ? 'Try widening the dates, raising the budget ceiling, or clearing the filters to see everything.'
                    : 'Nobody has posted an upcoming trip. Be the first — plan one and let travellers apply.'
            "
        >
            <a v-if="hasFilters" :href="route('tours.index')" class="btn-primary">
                Clear all filters
            </a>

            <PostTripButton v-else />
        </EmptyState>

        <div
            v-else
            class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <TourPlanCard
                v-for="trip in trips.data"
                :key="trip.id"
                :trip="trip"
            />
        </div>

        <PaginationLinks :paginator="trips" />
    </div>
</template>
