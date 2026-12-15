<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { avatarColor } from '@/Composables/avatarColors';
import { Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * The next open trips, as a row of tall cards at the top of the feed.
 */
defineProps({
    trips: { type: Array, default: () => [] },
});

function day(value) {
    return new Date(`${value}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
    });
}

// A phone swipes the row. A mouse has no swipe, so it gets an arrow on
// each side that still has cards, and can drag the row.
const row = ref(null);
const canGoBack = ref(false);
const canGoOn = ref(false);

let observer = null;
let drag = null;
let dragged = false;

function measure() {
    const el = row.value;

    if (! el) {
        return;
    }

    canGoBack.value = el.scrollLeft > 4;
    canGoOn.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
}

function go(direction) {
    row.value?.scrollBy({
        left: direction * row.value.clientWidth * 0.8,
        behavior: 'smooth',
    });
}

function startDrag(event) {
    dragged = false;

    if (event.pointerType === 'mouse' && event.button === 0) {
        drag = { x: event.clientX, left: row.value.scrollLeft };
        window.addEventListener('pointermove', moveDrag);
        window.addEventListener('pointerup', endDrag);
    }
}

function moveDrag(event) {
    const distance = event.clientX - drag.x;

    if (Math.abs(distance) > 5) {
        dragged = true;
    }

    if (dragged) {
        row.value.scrollLeft = drag.left - distance;
    }
}

function endDrag() {
    drag = null;
    window.removeEventListener('pointermove', moveDrag);
    window.removeEventListener('pointerup', endDrag);
}

// Letting go of a drag over a card is not a click on the card.
function stopClick(event) {
    if (dragged) {
        event.preventDefault();
        event.stopPropagation();
        dragged = false;
    }
}

onMounted(() => {
    measure();
    observer = new ResizeObserver(measure);
    observer.observe(row.value);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    endDrag();
});
</script>

<template>
    <section aria-label="Upcoming trips" class="relative">
        <div
            ref="row"
            class="scroll-hidden flex gap-2 overflow-x-auto bg-surface-card px-3 py-3 sm:bg-transparent sm:p-0"
            @scroll.passive="measure"
            @pointerdown="startDrag"
            @click.capture="stopClick"
            @dragstart.prevent
        >
            <Link
                :href="route('tours.create')"
                class="card flex h-48 w-28 shrink-0 flex-col overflow-hidden border border-line transition-opacity hover:opacity-90"
            >
                <span class="flex flex-1 items-center justify-center bg-brand-50 text-brand-600">
                    <AppIcon name="trips" class="!size-10" />
                </span>

                <span class="relative pb-3 pt-6 text-center text-[13px] font-semibold text-ink">
                    <span class="absolute -top-4 left-1/2 flex size-8 -translate-x-1/2 items-center justify-center rounded-full bg-brand-600 text-white ring-4 ring-surface-card">
                        <AppIcon name="plus" class="!size-5" />
                    </span>
                    Post a trip
                </span>
            </Link>

            <Link
                v-for="trip in trips"
                :key="trip.id"
                :href="route('tours.show', trip.slug)"
                class="group relative h-48 w-28 shrink-0 overflow-hidden rounded-lg shadow-card"
                :class="avatarColor(trip.id).bg"
            >
                <img
                    v-if="trip.cover_url"
                    :src="trip.cover_url"
                    alt=""
                    loading="lazy"
                    class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                >

                <span class="absolute inset-0 bg-gradient-to-b from-black/20 via-transparent to-black/75" />

                <UserAvatar
                    class="absolute left-2 top-2 !ring-2 !ring-brand-600"
                    :url="trip.planner?.avatar_url"
                    :initials="trip.planner?.initials"
                    :name="trip.planner?.name"
                    size="sm"
                />

                <span class="absolute inset-x-2 bottom-2 text-white">
                    <span class="line-clamp-2 text-[13px] font-semibold leading-tight">{{ trip.title }}</span>
                    <span class="text-xs opacity-90">{{ day(trip.start_date) }}</span>
                </span>
            </Link>
        </div>

        <button
            v-show="canGoBack"
            type="button"
            class="absolute left-3 top-1/2 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-surface-card text-ink-muted shadow-lg ring-1 ring-black/5 transition hover:bg-surface-sunken hover:text-ink md:flex"
            aria-label="Earlier trips"
            @click="go(-1)"
        >
            <AppIcon name="chevron" class="rotate-180" />
        </button>

        <button
            v-show="canGoOn"
            type="button"
            class="absolute right-3 top-1/2 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-surface-card text-ink-muted shadow-lg ring-1 ring-black/5 transition hover:bg-surface-sunken hover:text-ink md:flex"
            aria-label="More trips"
            @click="go(1)"
        >
            <AppIcon name="chevron" />
        </button>
    </section>
</template>
