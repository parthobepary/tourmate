<script setup>
import { computed } from 'vue';
import RepeatingFieldList from '@/Components/RepeatingFieldList.vue';

const rows = defineModel({ type: Array, required: true });
const errors = defineModel('errors', { type: Object, default: () => ({}) });

const props = defineProps({
    categories: { type: Array, default: () => [] },
});

// The days run from one, so a new row picks the next free number.
const nextDay = computed(() => {
    const highest = rows.value.reduce(
        (top, row) => Math.max(top, Number(row.day_number) || 0),
        0,
    );

    return highest + 1;
});

/**
 * The error for one field of one row, if there is one.
 *
 * The nested stops have their own errors, and their keys are deeper —
 * `itinerary.0.stops.1.title` — so they are read from the same error
 * object.
 */
function errorAt(index, key) {
    return errors.value?.[`itinerary.${index}.${key}`] ?? null;
}

function stopErrorAt(dayIndex, stopIndex, key) {
    return errors.value?.[`itinerary.${dayIndex}.stops.${stopIndex}.${key}`] ?? null;
}

/**
 * A blank stop. It carries a client-only key so Vue does not reuse a
 * row's DOM when a middle row is removed.
 */
let nextKey = 0;

function blankStop() {
    return {
        id: null,
        title: '',
        place: '',
        starts_at: '',
        ends_at: '',
        duration_minutes: '',
        note: '',
        estimated_cost: '',
        category: 'other',
        _key: `stop-${nextKey++}`,
    };
}

/**
 * Add a stop to a day.
 */
function addStop(day) {
    day.stops = [...(day.stops ?? []), blankStop()];
}

/**
 * Remove a stop from a day.
 */
function removeStop(day, stopIndex) {
    day.stops = (day.stops ?? []).filter((_, position) => position !== stopIndex);
}

/**
 * Move a stop up or down within its day.
 */
function moveStop(day, stopIndex, direction) {
    const stops = [...(day.stops ?? [])];

    const target = stopIndex + direction;

    if (target < 0 || target >= stops.length) {
        return;
    }

    const moved = stops[stopIndex];

    stops[stopIndex] = stops[target];
    stops[target] = moved;

    day.stops = stops;
}

// A day that was saved before stops existed has none, so they are
// filled in here rather than in the server.
for (const day of rows.value) {
    if (! Array.isArray(day.stops)) {
        day.stops = [];
    }
}
</script>

<template>
    <RepeatingFieldList
        v-model="rows"
        v-model:errors="errors"
        field="itinerary"
        error-prefix="itinerary"
        label="Add a day"
        placeholder="What are you doing that day?"
        :blank="{ day_number: nextDay, title: '', description: '', place: '', stops: [] }"
    >
        <template #default="{ row, index, error, remove }">
            <div class="space-y-2">
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="grid gap-2 sm:grid-cols-[5rem_1fr]">
                            <div>
                                <label class="label" :for="`day-number-${index}`">Day</label>

                                <input
                                    :id="`day-number-${index}`"
                                    v-model.number="row.day_number"
                                    type="number"
                                    min="1"
                                    max="60"
                                    class="input"
                                    :class="error('day_number') ? 'border-danger-600' : ''"
                                >
                            </div>

                            <div>
                                <label class="label" :for="`day-title-${index}`">Heading</label>

                                <input
                                    :id="`day-title-${index}`"
                                    v-model="row.title"
                                    type="text"
                                    maxlength="200"
                                    placeholder="What are you doing that day?"
                                    class="input"
                                    :class="error('title') ? 'border-danger-600' : ''"
                                >
                            </div>
                        </div>

                        <p v-if="error('day_number')" class="text-xs text-danger-600">
                            {{ error('day_number') }}
                        </p>

                        <p v-if="error('title')" class="text-xs text-danger-600">
                            {{ error('title') }}
                        </p>

                        <input
                            v-model="row.place"
                            type="text"
                            maxlength="200"
                            placeholder="Where (optional)"
                            class="input"
                        >

                        <textarea
                            v-model="row.description"
                            rows="2"
                            maxlength="1000"
                            placeholder="The plan for the day (optional)"
                            class="input"
                        />

                        <!-- The stops of the day. -->
                        <div class="rounded-lg border border-line bg-surface-sunken/50 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                    Stops
                                </p>

                                <button
                                    type="button"
                                    class="btn-secondary px-2 py-1 text-xs"
                                    @click="addStop(row)"
                                >
                                    Add stop
                                </button>
                            </div>

                            <p
                                v-if="! row.stops?.length"
                                class="mt-2 text-xs text-ink-muted"
                            >
                                Nothing planned for this day yet.
                            </p>

                            <ul
                                v-else
                                class="mt-2 space-y-2"
                            >
                                <li
                                    v-for="(stop, stopIndex) in row.stops"
                                    :key="stop._key ?? stop.id ?? stopIndex"
                                    class="rounded-lg border border-line bg-surface-card p-2"
                                >
                                    <div class="flex items-start gap-2">
                                        <div class="min-w-0 flex-1 space-y-2">
                                            <input
                                                v-model="stop.title"
                                                type="text"
                                                maxlength="200"
                                                placeholder="Boat to the island"
                                                class="input"
                                                :class="stopErrorAt(index, stopIndex, 'title') ? 'border-danger-600' : ''"
                                            >

                                            <p
                                                v-if="stopErrorAt(index, stopIndex, 'title')"
                                                class="text-xs text-danger-600"
                                            >
                                                {{ stopErrorAt(index, stopIndex, 'title') }}
                                            </p>

                                            <input
                                                v-model="stop.place"
                                                type="text"
                                                maxlength="200"
                                                placeholder="Where (optional)"
                                                class="input"
                                            >

                                            <div class="grid grid-cols-3 gap-2">
                                                <div>
                                                    <input
                                                        v-model="stop.starts_at"
                                                        type="time"
                                                        class="input"
                                                    >
                                                </div>

                                                <div>
                                                    <input
                                                        v-model="stop.ends_at"
                                                        type="time"
                                                        class="input"
                                                    >
                                                </div>

                                                <div>
                                                    <input
                                                        v-model="stop.duration_minutes"
                                                        type="number"
                                                        min="0"
                                                        max="1440"
                                                        placeholder="Min"
                                                        class="input"
                                                    >
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <input
                                                        v-model="stop.estimated_cost"
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        placeholder="Est. cost"
                                                        class="input"
                                                    >
                                                </div>

                                                <div>
                                                    <select
                                                        v-model="stop.category"
                                                        class="input"
                                                    >
                                                        <option
                                                            v-for="category in categories"
                                                            :key="category"
                                                            :value="category"
                                                        >
                                                            {{ category }}
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 flex-col gap-1">
                                            <button
                                                type="button"
                                                class="btn-secondary px-2"
                                                :disabled="stopIndex === 0"
                                                :aria-label="`Move stop ${stopIndex + 1} up`"
                                                @click="moveStop(row, stopIndex, -1)"
                                            >
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                                </svg>
                                            </button>

                                            <button
                                                type="button"
                                                class="btn-secondary px-2"
                                                :disabled="stopIndex === (row.stops?.length ?? 0) - 1"
                                                :aria-label="`Move stop ${stopIndex + 1} down`"
                                                @click="moveStop(row, stopIndex, 1)"
                                            >
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>

                                            <button
                                                type="button"
                                                class="btn-secondary px-2 text-danger-600"
                                                :aria-label="`Remove stop ${stopIndex + 1}`"
                                                @click="removeStop(row, stopIndex)"
                                            >
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="btn-secondary shrink-0 px-2.5"
                        :aria-label="`Remove day ${index + 1}`"
                        @click="remove"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
    </RepeatingFieldList>
</template>
