<script setup>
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
        class="flex flex-col overflow-hidden rounded-card border border-line bg-surface-card shadow-card transition-shadow hover:shadow-raised"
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

        <div class="flex flex-1 flex-col p-5">
            <h3 class="font-semibold text-ink">
                <Link
                    :href="route('tours.show', trip.slug)"
                    class="inline-block min-h-[2rem] py-1 hover:text-brand-800 hover:underline"
                >
                    {{ trip.title }}
                </Link>
            </h3>

            <p class="mt-0.5 flex items-center gap-1.5 text-sm text-ink-muted">
                <svg
                    class="size-3.5 shrink-0 text-ink-faint"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                    />
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                    />
                </svg>

                {{ trip.destination }}
            </p>

            <!-- The kind of trip, so a traveller can tell a beach run
                 from a hill trek without opening it. -->
            <p
                v-if="trip.trip_type_label"
                class="mt-2 inline-flex rounded-full bg-surface-sunken px-2.5 py-1 text-xs font-medium text-ink-muted"
            >
                {{ trip.trip_type_label }}
            </p>

            <dl
                class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm text-ink-muted"
            >
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                        Dates
                    </dt>
                    <dd class="mt-0.5">{{ dateRange }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                        Budget
                    </dt>
                    <dd class="mt-0.5">{{ budget }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                        Group
                    </dt>
                    <dd class="mt-0.5">{{ groupSize }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                        Seats
                    </dt>
                    <dd
                        class="mt-0.5"
                        :class="seatsLeft === 0 ? 'font-medium text-danger-600' : ''"
                    >
                        {{ seatsLabel }}
                    </dd>
                </div>
            </dl>

            <div
                v-if="trip.user"
                class="mt-5 flex items-center gap-2 border-t border-line pt-4"
            >
                <UserAvatar
                    :url="trip.user.avatar_url"
                    :initials="trip.user.initials"
                    :name="trip.user.name"
                    size="sm"
                />

                <span class="truncate text-sm text-ink-muted">
                    {{ trip.user.name }}
                </span>
            </div>
        </div>
    </div>
</template>
