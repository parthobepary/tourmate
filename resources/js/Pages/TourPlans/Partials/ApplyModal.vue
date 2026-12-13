<script setup>
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    tripSlug: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(['close']);

const form = useForm({
    message: '',
});

const message = ref('');

watch(
    () => props.show,
    (value) => {
        if (value) {
            message.value = '';
            form.reset();
            form.clearErrors();
        }
    },
);

function submit() {
    form.post(route('interests.store', props.tripSlug), {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
        },
    });
}
</script>

<template>
    <Modal
        :show="show"
        max-width="lg"
        @close="emit('close')"
    >
        <div class="p-6">
            <h2 class="text-lg font-semibold text-ink">
                Apply to join this trip
            </h2>

            <p class="mt-2 text-sm text-ink-muted">
                Tell the planner a little about yourself. They will review
                your application and let you know.
            </p>

            <form
                class="mt-6"
                @submit.prevent="submit"
            >
                <label
                    for="interest-message"
                    class="label"
                >
                    Message
                    <span class="font-normal text-ink-faint">(optional)</span>
                </label>

                <textarea
                    id="interest-message"
                    v-model="form.message"
                    rows="4"
                    maxlength="1000"
                    placeholder="I'm from Uttara, and I can share the bus booking."
                    class="input mt-1.5"
                ></textarea>

                <InputError
                    class="mt-2"
                    :message="form.errors.message"
                />

                <div class="mt-6 flex justify-end gap-3">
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
                        <span v-if="form.processing">Sending…</span>
                        <span v-else>Send application</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </Modal>
</template>
