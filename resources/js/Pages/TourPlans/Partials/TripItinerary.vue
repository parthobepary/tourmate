<script setup>
import Card from '@/Components/Card.vue';
import ItineraryDayCard from '@/Components/ItineraryDayCard.vue';
import TabBar from '@/Components/TabBar.vue';
import { computed, ref, watch } from 'vue';

/**
 * The day-by-day plan.
 *
 * On a phone the days are tabs, because a two-week trip as a long list
 * is a lot of scrolling to find today.
 */
const props = defineProps({
    days: { type: Array, default: () => [] },
});

const tabs = computed(() => props.days.map((day) => ({
    key: day.id,
    label: `Day ${day.day_number}`,
})));

const active = ref(null);

// The first day is showing when the plan arrives. The days can also
// arrive over the wire, so the choice follows them.
watch(
    () => props.days,
    (days) => {
        const stillThere = days.some((day) => day.id === active.value);

        if (! stillThere) {
            active.value = days.length ? days[0].id : null;
        }
    },
    { immediate: true },
);

const current = computed(() => props.days.find((day) => day.id === active.value) ?? null);
</script>

<template>
    <Card v-if="days.length">
        <h2 class="section-title">Itinerary</h2>

        <div class="mt-3">
            <TabBar v-model="active" :tabs="tabs" />
        </div>

        <div class="mt-4">
            <ItineraryDayCard v-if="current" :day="current" />
        </div>
    </Card>
</template>
