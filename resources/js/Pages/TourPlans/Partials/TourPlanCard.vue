<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import TripCover from '@/Pages/TourPlans/Partials/TripCover.vue';
import { statusClasses, statusLabels } from '@/Composables/tourStatus';
import { useTourFormatting } from '@/Composables/useTourFormatting';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    trip: {
        type: Object,
        required: true,
    },
});

const { dateRange, budget, groupSize, seatsLeft, seatsLabel } = useTourFormatting(props.trip);

/**
 * The trip's status, read as a pill.
 *
 * A trip that is closed or finished still shows in the list, so it needs
 * to say so. A trip that is open and nearly full says that too.
 */
const badge = computed(() => {
    if (props.trip.status !== 'open') {
        return {
            label: statusLabels[props.trip.status] ?? props.trip.status,
            classes: statusClasses[props.trip.status] ?? statusClasses.closed,
        };
    }

    if (seatsLeft.value === 0) {
        return {
            label: 'Full',
            classes: 'bg-surface-sunken text-ink-muted ring-line',
        };
    }

    if (seatsLeft.value <= 2) {
        return {
            label: `${seatsLeft.value} left`,
            classes: 'bg-danger-50 text-danger-700 ring-danger-100',
        };
    }

    return null;
});
</script>

<template>
    <div
        class="card flex flex-col overflow-hidden transition-shadow hover:shadow-raised"
    >
        <Link
            :href="route('tours.show', trip.slug)"
            class="relative block"
        >
            <TripCover
                :cover-url="trip.cover_url"
                :alt="trip.title"
                :placeholder="trip.destination"
                compact
            />

            <!-- The status sits on the cover, so it is read before the
                 title. A closed trip should not look like an open one. -->
            <span
                v-if="badge"
                class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold shadow-card backdrop-blur"
                :class="badge.classes"
            >
                {{ badge.label }}
            </span>
        </Link>

        <div class="flex flex-1 flex-col p-4">
            <p class="text-[13px] font-semibold uppercase text-danger-600">{{ dateRange }}</p>

            <h3 class="mt-0.5 text-[17px] font-semibold leading-snug text-ink">
                <Link
                    :href="route('tours.show', trip.slug)"
                    class="line-clamp-2 hover:underline"
                >
                    {{ trip.title }}
                </Link>
            </h3>

            <p class="mt-1 flex items-center gap-1.5 text-[15px] text-ink-muted">
                <AppIcon name="place" class="!size-4 shrink-0" />
                <span class="truncate">{{ trip.destination }}</span>
            </p>

            <p class="mt-1 text-[15px] text-ink-muted">
                {{ budget }} ·
                <span :class="seatsLeft === 0 ? 'font-medium text-danger-600' : ''">{{ seatsLabel }}</span>
                <span class="sr-only">{{ groupSize }}</span>
            </p>

            <div class="mt-2 flex items-center justify-between gap-2 pb-3">
                <span v-if="trip.user" class="flex min-w-0 items-center gap-2">
                    <UserAvatar
                        class="!size-6 !text-[9px]"
                        :url="trip.user.avatar_url"
                        :initials="trip.user.initials"
                        size="sm"
                    />
                    <span class="truncate text-[13px] text-ink-muted">{{ trip.user.name }}</span>
                </span>

                <!-- The kind of trip, so a traveller can tell a beach run
                     from a hill trek without opening it. -->
                <span
                    v-if="trip.trip_type_label"
                    class="shrink-0 rounded-full bg-surface-sunken px-2.5 py-1 text-xs font-medium text-ink-muted"
                >
                    {{ trip.trip_type_label }}
                </span>
            </div>

            <Link
                :href="route('tours.show', trip.slug)"
                class="btn-secondary mt-auto w-full"
            >
                View trip
            </Link>
        </div>
    </div>
</template>
