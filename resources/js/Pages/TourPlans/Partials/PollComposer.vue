<script setup>
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * The composer for a question put to the group.
 *
 * The answers are a repeater: a blank row is dropped before the form is
 * sent, and again on the server in the same order, so an error always
 * lands on the row that is on screen.
 */
const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    tourSlug: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(['close']);

const CATEGORIES = [
    { value: 'general', label: 'General' },
    { value: 'destination', label: 'Destination' },
    { value: 'dates', label: 'Dates' },
    { value: 'transport', label: 'Transport' },
    { value: 'accommodation', label: 'Stay' },
    { value: 'activities', label: 'Activities' },
];

const form = useForm({
    question: '',
    category: 'general',
    type: 'single',
    is_anonymous: false,
    closes_at: '',
    options: [],
});

// A client-only key, so Vue does not reuse a row's DOM when a middle
// row is removed. It is stripped before the form is sent.
let nextKey = 0;

function blankOptions() {
    return [
        { label: '', note: '', _key: nextKey++ },
        { label: '', note: '', _key: nextKey++ },
    ];
}

form.options = blankOptions();

const canAdd = computed(() => form.options.length < 10);

function addOption() {
    if (! canAdd.value) {
        return;
    }

    form.options = [...form.options, { label: '', note: '', _key: nextKey++ }];
}

function removeOption(index) {
    // A poll needs two answers, so the last two cannot be taken away.
    if (form.options.length <= 2) {
        return;
    }

    form.options = form.options.filter((_, position) => position !== index);
}

function reset() {
    form.reset();
    form.question = '';
    form.category = 'general';
    form.type = 'single';
    form.is_anonymous = false;
    form.closes_at = '';
    form.options = blankOptions();
    form.clearErrors();
}

function submit() {
    // The blank rows are dropped here and again on the server, in the
    // same order, so an error always lands on the row on screen.
    form.options = form.options
        .filter((row) => (row.label ?? '').trim() !== '')
        .map(({ _key, ...row }) => row);

    form.post(route('tours.polls.store', props.tourSlug), {
        preserveScroll: true,
        onSuccess: () => {
            reset();
            emit('close');
        },
    });
}

watch(
    () => props.show,
    (value) => {
        if (! value) {
            form.clearErrors();
        }
    },
);
</script>

<template>
    <Modal
        :show="show"
        max-width="lg"
        @close="emit('close')"
    >
        <div class="p-6">
            <h2 class="text-lg font-semibold text-ink">
                Ask the group
            </h2>

            <p class="mt-2 text-sm text-ink-muted">
                Put a question to everybody on this trip. They can answer
                it on the trip page, and you close it when the group has
                decided.
            </p>

            <form
                class="mt-6 space-y-5"
                @submit.prevent="submit"
            >
                <div>
                    <label
                        for="poll-question"
                        class="label"
                    >
                        The question
                    </label>

                    <input
                        id="poll-question"
                        v-model="form.question"
                        type="text"
                        maxlength="200"
                        required
                        autofocus
                        placeholder="Which bus do we take?"
                        class="input mt-1.5"
                    >

                    <InputError
                        class="mt-2"
                        :message="form.errors.question"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="poll-category"
                            class="label"
                        >
                            About
                        </label>

                        <select
                            id="poll-category"
                            v-model="form.category"
                            class="input mt-1.5"
                        >
                            <option
                                v-for="category in CATEGORIES"
                                :key="category.value"
                                :value="category.value"
                            >
                                {{ category.label }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            for="poll-type"
                            class="label"
                        >
                            Answers
                        </label>

                        <select
                            id="poll-type"
                            v-model="form.type"
                            class="input mt-1.5"
                        >
                            <option value="single">One per person</option>
                            <option value="multiple">As many as you like</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label
                        for="poll-closes"
                        class="label"
                    >
                        Close it on
                        <span class="font-normal text-ink-faint">(optional)</span>
                    </label>

                    <input
                        id="poll-closes"
                        v-model="form.closes_at"
                        type="datetime-local"
                        class="input mt-1.5"
                    >

                    <InputError
                        class="mt-2"
                        :message="form.errors.closes_at"
                    />
                </div>

                <!-- The answers the group picks between. -->
                <div>
                    <span class="label">The answers</span>

                    <ul class="mt-2 space-y-2">
                        <li
                            v-for="(option, index) in form.options"
                            :key="option._key"
                            class="rounded-lg border border-line bg-surface-sunken/50 p-3"
                        >
                            <div class="flex items-start gap-2">
                                <input
                                    v-model="option.label"
                                    type="text"
                                    maxlength="120"
                                    placeholder="Green Line, 8am"
                                    :aria-label="`Answer ${index + 1}`"
                                    class="input"
                                >

                                <button
                                    type="button"
                                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-line bg-surface-card text-ink-muted transition-colors hover:bg-surface-sunken hover:text-danger-600 disabled:cursor-not-allowed disabled:opacity-40"
                                    :disabled="form.options.length <= 2"
                                    :aria-label="`Remove answer ${index + 1}`"
                                    @click="removeOption(index)"
                                >
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <input
                                v-model="option.note"
                                type="text"
                                maxlength="300"
                                placeholder="A note about it (optional)"
                                :aria-label="`Note for answer ${index + 1}`"
                                class="input mt-2 text-sm"
                            >
                        </li>
                    </ul>

                    <button
                        v-if="canAdd"
                        type="button"
                        class="mt-2 inline-flex min-h-[2.5rem] items-center gap-1.5 rounded-lg border border-line bg-surface-card px-3 text-xs font-semibold text-ink transition-colors hover:bg-surface-sunken"
                        @click="addOption"
                    >
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>

                        Add another answer
                    </button>

                    <p
                        v-if="form.errors.options"
                        class="mt-1.5 text-xs text-danger-600"
                    >
                        {{ form.errors.options }}
                    </p>
                </div>

                <!-- The names behind the votes. -->
                <label class="flex min-h-[2.5rem] cursor-pointer items-center gap-2.5">
                    <input
                        v-model="form.is_anonymous"
                        type="checkbox"
                        class="size-4 rounded border-line text-brand-600 focus:ring-brand-500"
                    >

                    <span class="text-sm text-ink-muted">
                        Keep it anonymous — show the tally but not who voted
                    </span>
                </label>

                <div class="flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="emit('close')"
                    >
                        Cancel
                    </button>

                    <PrimaryButton
                        type="submit"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing">Asking…</span>
                        <span v-else>Ask the group</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </Modal>
</template>
