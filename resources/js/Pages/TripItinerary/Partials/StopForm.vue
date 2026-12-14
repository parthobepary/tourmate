<script setup>
import Modal from '@/Components/Modal.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * The form for adding or changing a stop in the plan.
 *
 * The estimated cost is entered in the trip's own currency, in the
 * units people actually think in — taka, not paisa — and turned into
 * the minor unit on the way in, so the arithmetic stays whole.
 */
const props = defineProps({
    show: { type: Boolean, default: false },
    // The stop being changed, or null for a new one.
    stop: { type: Object, default: null },
    // The day the stop belongs to.
    day: { type: Object, default: null },
    tourSlug: { type: String, required: true },
    // The trip's currency. The form shows amounts in the units people
    // think in and sends the minor unit.
    currency: { type: String, default: 'BDT' },
    // How many of the currency's small unit make one whole one. The
    // server sends it, so a currency with a different scale would not
    // break the form.
    scale: { type: Number, default: 100 },
    categories: { type: Array, default: () => [] },
    categoryLabels: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['close']);

const form = ref({
    title: '',
    place: '',
    starts_at: '',
    ends_at: '',
    duration_minutes: '',
    note: '',
    estimated_cost: '',
    category: 'other',
});

const errors = ref({});
const saving = ref(false);

/**
 * The cost in the units people type, so the form shows "500" and not
 * "50000".
 */
watch(
    () => [props.show, props.stop],
    () => {
        if (! props.show) {
            return;
        }

        const stop = props.stop;

        form.value = {
            title: stop?.title ?? '',
            place: stop?.place ?? '',
            starts_at: stop?.starts_at ?? '',
            ends_at: stop?.ends_at ?? '',
            duration_minutes: stop?.duration_minutes ?? '',
            note: stop?.note ?? '',
            // The stored cost is in the minor unit, so it is scaled back
            // for the form.
            estimated_cost: stop?.estimated_cost !== null && stop?.estimated_cost !== undefined
                ? (stop.estimated_cost / props.scale).toFixed(2)
                : '',
            category: stop?.category ?? 'other',
        };

        errors.value = {};
    },
    { immediate: true },
);

/**
 * The cost in the minor unit, ready to be sent.
 */
const minorCost = computed(() => {
    if (form.value.estimated_cost === '' || form.value.estimated_cost === null) {
        return null;
    }

    const amount = Number(form.value.estimated_cost);

    if (! Number.isFinite(amount)) {
        return null;
    }

    return Math.round(amount * props.scale);
});

function submit() {
    if (saving.value) {
        return;
    }

    saving.value = true;
    errors.value = {};

    const payload = {
        title: form.value.title,
        place: form.value.place === '' ? null : form.value.place,
        starts_at: form.value.starts_at === '' ? null : form.value.starts_at,
        ends_at: form.value.ends_at === '' ? null : form.value.ends_at,
        duration_minutes: form.value.duration_minutes === '' ? null : form.value.duration_minutes,
        note: form.value.note === '' ? null : form.value.note,
        estimated_cost: minorCost.value,
        category: form.value.category,
    };

    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            saving.value = false;

            emit('close');
        },
        onError: (received) => {
            saving.value = false;

            errors.value = received;
        },
        onFinish: () => {
            saving.value = false;
        },
    };

    if (props.stop) {
        router.patch(
            route('tours.itinerary.stops.update', [props.tourSlug, props.stop.id]),
            payload,
            options,
        );

        return;
    }

    router.post(
        route('tours.itinerary.stops.store', [props.tourSlug, props.day.id]),
        payload,
        options,
    );
}
</script>

<template>
    <Modal
        :show="show"
        max-width="lg"
        @close="emit('close')"
    >
        <form class="p-6" @submit.prevent="submit">
            <h2 class="text-lg font-semibold text-ink">
                {{ stop ? 'Change this stop' : 'Add a stop' }}
            </h2>

            <p
                v-if="day"
                class="mt-1 text-sm text-ink-muted"
            >
                Day {{ day.day_number }} — {{ day.title }}
            </p>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="stop-title" class="label">
                        What are you doing?
                    </label>

                    <input
                        id="stop-title"
                        v-model="form.title"
                        type="text"
                        maxlength="200"
                        required
                        placeholder="Boat to the island"
                        class="input mt-1.5"
                        :class="errors.title ? 'border-danger-600' : ''"
                    >

                    <p v-if="errors.title" class="mt-1 text-xs text-danger-600">
                        {{ errors.title }}
                    </p>
                </div>

                <div>
                    <label for="stop-place" class="label">
                        Where
                    </label>

                    <input
                        id="stop-place"
                        v-model="form.place"
                        type="text"
                        maxlength="200"
                        placeholder="Sajek, Bandarban"
                        class="input mt-1.5"
                        :class="errors.place ? 'border-danger-600' : ''"
                    >

                    <p class="mt-1 text-xs text-ink-faint">
                        A name your group uses. The app has no place directory,
                        so nothing here is checked against a real listing.
                    </p>

                    <p v-if="errors.place" class="mt-1 text-xs text-danger-600">
                        {{ errors.place }}
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="stop-start" class="label">
                            Starts
                        </label>

                        <input
                            id="stop-start"
                            v-model="form.starts_at"
                            type="time"
                            class="input mt-1.5"
                            :class="errors.starts_at ? 'border-danger-600' : ''"
                        >

                        <p v-if="errors.starts_at" class="mt-1 text-xs text-danger-600">
                            {{ errors.starts_at }}
                        </p>
                    </div>

                    <div>
                        <label for="stop-end" class="label">
                            Ends
                        </label>

                        <input
                            id="stop-end"
                            v-model="form.ends_at"
                            type="time"
                            class="input mt-1.5"
                            :class="errors.ends_at ? 'border-danger-600' : ''"
                        >

                        <p v-if="errors.ends_at" class="mt-1 text-xs text-danger-600">
                            {{ errors.ends_at }}
                        </p>
                    </div>

                    <div>
                        <label for="stop-duration" class="label">
                            Minutes
                        </label>

                        <input
                            id="stop-duration"
                            v-model="form.duration_minutes"
                            type="number"
                            min="0"
                            max="1440"
                            class="input mt-1.5"
                            :class="errors.duration_minutes ? 'border-danger-600' : ''"
                        >

                        <p v-if="errors.duration_minutes" class="mt-1 text-xs text-danger-600">
                            {{ errors.duration_minutes }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="stop-cost" class="label">
                            Estimated cost
                        </label>

                        <input
                            id="stop-cost"
                            v-model="form.estimated_cost"
                            type="number"
                            min="0"
                            step="0.01"
                            placeholder="500"
                            class="input mt-1.5"
                            :class="errors.estimated_cost ? 'border-danger-600' : ''"
                        >

                        <p class="mt-1 text-xs text-ink-faint">
                            Your own estimate, for the whole group. Leave it empty
                            if you do not know — an empty estimate is not a free stop.
                        </p>

                        <p v-if="errors.estimated_cost" class="mt-1 text-xs text-danger-600">
                            {{ errors.estimated_cost }}
                        </p>
                    </div>

                    <div>
                        <label for="stop-category" class="label">
                            Budget heading
                        </label>

                        <select
                            id="stop-category"
                            v-model="form.category"
                            class="input mt-1.5"
                        >
                            <option
                                v-for="category in categories"
                                :key="category"
                                :value="category"
                            >
                                {{ categoryLabels[category] ?? category }}
                            </option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="stop-note" class="label">
                        Note
                    </label>

                    <textarea
                        id="stop-note"
                        v-model="form.note"
                        rows="3"
                        maxlength="1000"
                        placeholder="Book the boat at the counter the day before"
                        class="input mt-1.5"
                        :class="errors.note ? 'border-danger-600' : ''"
                    />

                    <p v-if="errors.note" class="mt-1 text-xs text-danger-600">
                        {{ errors.note }}
                    </p>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    class="btn-secondary"
                    @click="emit('close')"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="btn-primary"
                    :disabled="saving"
                >
                    {{ stop ? 'Save changes' : 'Add stop' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
