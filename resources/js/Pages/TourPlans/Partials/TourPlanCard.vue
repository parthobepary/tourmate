<script setup>
import UserAvatar from '@/Components/UserAvatar.vue';
import TripCover from '@/Pages/TourPlans/Partials/TripCover.vue';
import { useTourFormatting } from '@/Composables/useTourFormatting';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    trip: {
        type: Object,
        required: true,
    },
});

const { dateRange, budget, groupSize, seatsLeft, seatsLabel } = useTourFormatting(props.trip);
</script>

<template>
    <div
        class="flex flex-col overflow-hidden rounded-card border border-line bg-surface-card shadow-card transition-shadow hover:shadow-raised"
    >
        <Link
            :href="route('tours.show', trip.slug)"
            class="block"
        >
            <TripCover
                :cover-url="trip.cover_url"
                :alt="trip.title"
                :placeholder="trip.destination"
                compact
            />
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

            <p class="mt-0.5 text-sm text-ink-muted">
                {{ trip.destination }}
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
