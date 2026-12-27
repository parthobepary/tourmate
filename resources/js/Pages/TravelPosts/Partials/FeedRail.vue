<script setup>
import UserAvatar from '@/Components/UserAvatar.vue';
import { avatarColor } from '@/Composables/avatarColors';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * Beside the feed: the reader's own next trips, and people they do not
 * follow yet.
 */
defineProps({
    trips: { type: Array, default: () => [] },
    travellers: { type: Array, default: () => [] },
});

const busy = ref(null);

function follow(traveller) {
    busy.value = traveller.id;

    router.post(route('users.follow', traveller.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            busy.value = null;
        },
    });
}

function datePart(value, options) {
    return new Date(`${value}T00:00:00`).toLocaleDateString(undefined, options);
}
</script>

<template>
    <div class="space-y-4">
        <section v-if="trips.length" class="rounded-card bg-surface-card p-2 shadow-card">
            <div class="flex items-center justify-between px-2 pb-1 pt-1.5">
                <h2 class="text-[17px] font-bold text-ink">Your next trips</h2>

                <Link :href="route('dashboard')" class="link-brand text-sm">See all</Link>
            </div>

            <ul>
                <li v-for="trip in trips" :key="trip.id">
                    <Link
                        :href="route('tours.show', trip.slug)"
                        class="flex items-center gap-3 rounded-lg p-2 transition-colors hover:bg-surface-sunken"
                    >
                        <span class="flex size-11 shrink-0 flex-col items-center justify-center rounded-lg bg-brand-50 leading-none">
                            <span class="text-[10px] font-semibold uppercase text-rose-600">
                                {{ datePart(trip.start_date, { month: 'short' }) }}
                            </span>
                            <span class="mt-0.5 text-[17px] font-bold text-ink">
                                {{ datePart(trip.start_date, { day: 'numeric' }) }}
                            </span>
                        </span>

                        <span class="min-w-0">
                            <span class="block truncate text-[15px] font-semibold text-ink">{{ trip.title }}</span>
                            <span class="block truncate text-[13px] text-ink-muted">{{ trip.destination }}</span>
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="travellers.length" class="rounded-card bg-surface-card p-2 shadow-card">
            <div class="flex items-center justify-between px-2 pb-1 pt-1.5">
                <h2 class="text-[17px] font-bold text-ink">People to travel with</h2>

                <Link :href="route('partners.index')" class="link-brand text-sm">See all</Link>
            </div>

            <ul>
                <li
                    v-for="traveller in travellers"
                    :key="traveller.id"
                    class="flex items-center gap-2 rounded-lg p-2 transition-colors hover:bg-surface-sunken"
                >
                    <Link
                        :href="route('profile.show', traveller.uuid)"
                        class="flex min-w-0 flex-1 items-center gap-3"
                    >
                        <UserAvatar
                            :url="traveller.avatar_url"
                            :initials="traveller.initials"
                            :name="traveller.name"
                            :tone="avatarColor(traveller.id)"
                        />

                        <span class="min-w-0">
                            <span class="block truncate text-[15px] font-semibold text-ink">{{ traveller.name }}</span>
                            <span v-if="traveller.city" class="block truncate text-[13px] text-ink-muted">{{ traveller.city }}</span>
                        </span>
                    </Link>

                    <button
                        type="button"
                        class="min-h-[2rem] shrink-0 rounded-lg bg-brand-50 px-3 text-sm font-semibold text-brand-700 transition-colors hover:bg-brand-100 disabled:opacity-50"
                        :disabled="busy === traveller.id"
                        :aria-label="`Follow ${traveller.name}`"
                        @click="follow(traveller)"
                    >
                        Follow
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>
