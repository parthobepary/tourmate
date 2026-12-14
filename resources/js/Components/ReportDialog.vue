<script setup>
import Modal from '@/Components/Modal.vue';
import { useForm } from '@inertiajs/vue3';

/**
 * The dialog for reporting a post, a comment or a person.
 *
 * The subject is passed in as a prop, so the same dialog serves all
 * three — the server works out which one it is from what is sent.
 */
const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    // What is being reported: 'travel_post_id', 'post_comment_id',
    // 'reported_user_id' or 'tour_plan_id'.
    subjectKey: {
        type: String,
        default: 'travel_post_id',
    },
    subjectId: {
        type: Number,
        required: true,
    },
    // The name of the thing, so the dialog can say what it is about.
    subjectName: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close']);

const reasons = [
    { value: 'spam', label: 'Spam' },
    { value: 'harassment', label: 'Harassment or bullying' },
    { value: 'hate', label: 'Hate speech' },
    { value: 'sexual', label: 'Unwanted sexual content' },
    { value: 'false_information', label: 'False information' },
    { value: 'other', label: 'Something else' },
];

const form = useForm({
    reason: 'spam',
    note: '',
    travel_post_id: null,
    post_comment_id: null,
    reported_user_id: null,
    tour_plan_id: null,
});

function submit() {
    form[props.subjectKey] = props.subjectId;

    form.post(route('reports.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('reason', 'note');
            emit('close');
        },
    });
}

function close() {
    emit('close');
}
</script>

<template>
    <Modal
        :show="show"
        max-width="lg"
        @close="close"
    >
        <div class="p-6">
            <h2 class="text-lg font-semibold text-ink">
                Report
            </h2>

            <p class="mt-1 text-sm text-ink-muted">
                Tell us what is wrong{{ subjectName ? ` with ${subjectName}` : '' }}.
                We will look at it. Reporting something does not block the
                person.
            </p>

            <fieldset class="mt-5 space-y-2">
                <legend class="sr-only">
                    Reason
                </legend>

                <label
                    v-for="reason in reasons"
                    :key="reason.value"
                    class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-line px-3 py-2 transition-colors"
                    :class="form.reason === reason.value ? 'border-brand-500 bg-brand-50' : 'hover:bg-surface-sunken'"
                >
                    <input
                        v-model="form.reason"
                        type="radio"
                        name="report-reason"
                        :value="reason.value"
                        class="size-4 border-line-strong text-brand-600 focus:ring-brand-500"
                    >

                    <span class="text-sm text-ink">
                        {{ reason.label }}
                    </span>
                </label>
            </fieldset>

            <div class="mt-4">
                <label
                    for="report-note"
                    class="block text-sm font-medium text-ink"
                >
                    Anything else? (optional)
                </label>

                <textarea
                    id="report-note"
                    v-model="form.note"
                    rows="3"
                    maxlength="1000"
                    class="mt-1.5 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink shadow-sm placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                    placeholder="Tell us more…"
                />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    class="btn-secondary"
                    @click="close"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="btn-primary"
                    :disabled="form.processing"
                    @click="submit"
                >
                    <span v-if="form.processing">Sending…</span>

                    <span v-else>Send report</span>
                </button>
            </div>
        </div>
    </Modal>
</template>
