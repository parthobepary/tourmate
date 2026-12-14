<script setup>
import Modal from '@/Components/Modal.vue';
import { useForm } from '@inertiajs/vue3';

/**
 * The dialog for reporting a property.
 *
 * It is separate from the content report dialog because the reasons
 * are different: a listing is reported for a wrong price, for details
 * that have gone out of date, or because it should not be here at all.
 */
const props = defineProps({
    show: { type: Boolean, default: false },
    listingId: { type: Number, required: true },
    reasons: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = useForm({
    reason: 'wrong_price',
    note: '',
});

function submit() {
    form.post(route('accommodations.reports.store', props.listingId), {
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
                Report this place
            </h2>

            <p class="mt-1 text-sm text-ink-muted">
                Tell a moderator what is wrong. We will look at it and take the
                listing down if it should not be here.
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
                        name="listing-report-reason"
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
                    for="listing-report-note"
                    class="block text-sm font-medium text-ink"
                >
                    Anything else? (optional)
                </label>

                <textarea
                    id="listing-report-note"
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
