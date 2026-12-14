<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    guide: {
        type: Object,
        required: true,
    },
    reasons: {
        type: Object,
        default: () => ({}),
    },
    kinds: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    kind: 'listing',
    reason: '',
    note: '',
});

const open = ref(false);

function submit() {
    form.post(route('guides.reports.store', props.guide.slug), {
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
        <h2 class="section-title">Something wrong?</h2>

        <p class="mt-1 text-sm text-ink-muted">
            Tell us and a moderator will look at it.
        </p>

        <button
            v-if="! open"
            type="button"
            class="btn-secondary mt-4"
            @click="open = true"
        >
            Report this guide
        </button>

        <form v-else class="mt-4 space-y-4" @submit.prevent="submit">
            <div>
                <label for="report-kind" class="label">
                    What kind of problem is this?
                </label>

                <select
                    id="report-kind"
                    v-model="form.kind"
                    class="input mt-1.5"
                >
                    <option
                        v-for="(label, value) in kinds"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>

            <div>
                <label for="report-reason" class="label">Reason</label>

                <select
                    id="report-reason"
                    v-model="form.reason"
                    class="input mt-1.5"
                >
                    <option value="">Pick one</option>

                    <option
                        v-for="(label, value) in reasons"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>

                <p v-if="form.errors.reason" class="hint text-danger-600">
                    {{ form.errors.reason }}
                </p>
            </div>

            <div>
                <label for="report-note" class="label">
                    Anything else? (optional)
                </label>

                <textarea
                    id="report-note"
                    v-model="form.note"
                    rows="3"
                    maxlength="2000"
                    class="input mt-1.5"
                />
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    class="btn-primary"
                    :disabled="form.processing || form.reason === ''"
                >
                    Send the report
                </button>

                <button
                    type="button"
                    class="btn-ghost"
                    @click="open = false"
                >
                    Cancel
                </button>
            </div>
        </form>
    </div>
</template>
