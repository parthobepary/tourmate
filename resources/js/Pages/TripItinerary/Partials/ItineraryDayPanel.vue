<script setup>
import Card from '@/Components/Card.vue';
/**
 * One day of the plan, with the stops inside it.
 *
 * The stops are ordered, and the planner can move them up and down —
 * the order is what turns a list of places into a day you can actually
 * walk.
 */
defineProps({
    day: { type: Object, required: true },
    canEdit: { type: Boolean, default: false },
    categories: { type: Array, default: () => [] },
    categoryLabels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['add-stop', 'edit-stop', 'move-stop', 'remove-stop']);
</script>

<template>
    <Card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">
                    {{ day.day_number }}
                </span>

                <div class="min-w-0">
                    <h2 class="text-base font-semibold text-ink">
                        {{ day.title }}
                    </h2>

                    <p
                        v-if="day.place"
                        class="mt-0.5 text-xs text-ink-muted"
                    >
                        {{ day.place }}
                    </p>

                    <p
                        v-if="day.description"
                        class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-muted"
                    >
                        {{ day.description }}
                    </p>
                </div>
            </div>

            <button
                v-if="canEdit"
                type="button"
                class="btn-secondary shrink-0"
                @click="emit('add-stop')"
            >
                Add stop
            </button>
        </div>

        <p
            v-if="! day.stops?.length"
            class="mt-4 rounded-lg bg-surface-sunken px-4 py-5 text-center text-sm text-ink-muted"
        >
            Nothing planned for this day yet.
        </p>

        <ol
            v-else
            class="mt-4 space-y-2"
        >
            <li
                v-for="(stop, index) in day.stops"
                :key="stop.id"
                class="rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <div class="flex items-start gap-3">
                    <!-- Where the stop sits in the day. -->
                    <span
                        v-if="stop.starts_at"
                        class="shrink-0 rounded-md bg-surface-card px-2 py-1 text-xs font-semibold tabular-nums text-ink"
                    >
                        {{ stop.starts_at }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-ink">
                            {{ stop.title }}
                        </p>

                        <p
                            v-if="stop.place"
                            class="mt-0.5 text-xs text-ink-muted"
                        >
                            {{ stop.place }}
                        </p>

                        <p
                            v-if="stop.note"
                            class="mt-1.5 whitespace-pre-line text-xs leading-relaxed text-ink-muted"
                        >
                            {{ stop.note }}
                        </p>

                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span
                                v-if="stop.duration_minutes !== null"
                                class="pill bg-surface-card text-ink-muted ring-line"
                            >
                                {{ stop.duration_minutes }} min
                            </span>

                            <span
                                v-if="stop.estimated_cost !== null"
                                class="pill bg-surface-card text-ink-muted ring-line"
                            >
                                est. {{ stop.estimated_cost_display }}
                            </span>

                            <span class="pill bg-surface-card text-ink-muted ring-line">
                                {{ categoryLabels[stop.category] ?? stop.category }}
                            </span>
                        </div>
                    </div>
                </div>

                <!--
                    The actions sit on their own row under the stop.
                    Stacking them down the side made every stop card four
                    buttons tall, with a gap of empty space beside the
                    text.
                -->
                <div
                    v-if="canEdit"
                    class="mt-1.5 flex items-center justify-end gap-1"
                >
                    <button
                        type="button"
                        class="btn-secondary px-2"
                        :disabled="index === 0"
                        :aria-label="`Move ${stop.title} up`"
                        @click="emit('move-stop', stop, 'up')"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        class="btn-secondary px-2"
                        :disabled="index === day.stops.length - 1"
                        :aria-label="`Move ${stop.title} down`"
                        @click="emit('move-stop', stop, 'down')"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        class="btn-secondary px-2"
                        :aria-label="`Edit ${stop.title}`"
                        @click="emit('edit-stop', stop)"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        class="btn-secondary px-2 text-danger-600"
                        :aria-label="`Remove ${stop.title}`"
                        @click="emit('remove-stop', stop)"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </li>
        </ol>
    </Card>
</template>
