<script setup>
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

/**
 * The form that records money put into the trip's common fund.
 *
 * The same form adds a new row and corrects an existing one — only the
 * action and the title differ, so there is one set of rules rather than
 * two that can drift apart.
 *
 * Whose money it is, is a field. One person usually keeps the book for
 * the whole group, so the person typing is rarely the person paying.
 */
const props = defineProps({
    // The trip the fund belongs to.
    tourSlug: { type: String, required: true },
    // The people who may be credited.
    members: { type: Array, default: () => [] },
    // The ways money can change hands, as the server names them.
    methods: { type: Array, default: () => [] },
    // The currency of the trip. The fund is always in the trip's own
    // currency, so the picker is fixed rather than free.
    currency: { type: String, required: true },
    // The row being corrected, or null when a new one is being added.
    contribution: { type: Object, default: null },
});

const emit = defineEmits(['saved', 'cancelled']);

/**
 * The method labels. The server sends the keys; the words live here.
 */
const methodLabels = {
    cash: 'Cash',
    bkash: 'bKash',
    nagad: 'Nagad',
    rocket: 'Rocket',
    bank: 'Bank transfer',
    other: 'Other',
};

const blank = () => ({
    user_id: props.members[0]?.id ?? '',
    // Entered in whole units — what a person would write down — and the
    // server converts it to minor units.
    amount: '',
    method: 'cash',
    paid_on: new Date().toISOString().slice(0, 10),
    note: '',
});

const form = ref(blank());

const busy = ref(false);
const errors = ref({});

watch(
    () => props.contribution,
    (contribution) => {
        form.value = contribution
            ? {
                user_id: contribution.contributor?.id ?? '',
                amount: contribution.amount_value,
                method: contribution.method,
                paid_on: contribution.paid_on,
                note: contribution.note ?? '',
            }
            : blank();

        errors.value = {};
    },
    { immediate: true },
);

function submit() {
    if (busy.value) {
        return;
    }

    busy.value = true;
    errors.value = {};

    const payload = {
        user_id: form.value.user_id,
        amount: form.value.amount,
        method: form.value.method,
        paid_on: form.value.paid_on,
        note: form.value.note,
    };

    const options = {
        preserveScroll: true,
        preserveState: true,
        onError: (received) => {
            errors.value = received;
        },
        onSuccess: () => {
            // The modal closes only once the server has accepted it, so
            // a validation failure leaves the form open with the errors
            // on it.
            emit('saved');
        },
        onFinish: () => {
            busy.value = false;
        },
    };

    if (props.contribution) {
        router.patch(
            route('tours.contributions.update', [props.tourSlug, props.contribution.id]),
            payload,
            options,
        );

        return;
    }

    router.post(route('tours.contributions.store', props.tourSlug), payload, options);
}
</script>

<template>
    <form
        class="space-y-4"
        @submit.prevent="submit"
    >
        <div>
            <label for="contribution-who" class="label">Who put it in</label>

            <select
                id="contribution-who"
                v-model="form.user_id"
                class="input mt-1.5"
                :class="errors.user_id ? 'border-danger-500' : ''"
            >
                <option
                    v-for="member in members"
                    :key="member.id"
                    :value="member.id"
                >
                    {{ member.name }}
                </option>
            </select>

            <p v-if="errors.user_id" class="mt-1 text-xs text-danger-600">
                {{ errors.user_id }}
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="contribution-amount" class="label">
                    Amount
                    <span class="font-normal text-ink-faint">({{ currency }})</span>
                </label>

                <input
                    id="contribution-amount"
                    v-model="form.amount"
                    type="number"
                    min="0"
                    step="0.01"
                    inputmode="decimal"
                    class="input mt-1.5"
                    :class="errors.amount ? 'border-danger-500' : ''"
                >

                <p v-if="errors.amount" class="mt-1 text-xs text-danger-600">
                    {{ errors.amount }}
                </p>
            </div>

            <div>
                <label for="contribution-method" class="label">How</label>

                <select
                    id="contribution-method"
                    v-model="form.method"
                    class="input mt-1.5"
                >
                    <option
                        v-for="method in methods"
                        :key="method"
                        :value="method"
                    >
                        {{ methodLabels[method] ?? method }}
                    </option>
                </select>
            </div>
        </div>

        <div>
            <label for="contribution-date" class="label">Date</label>

            <input
                id="contribution-date"
                v-model="form.paid_on"
                type="date"
                class="input mt-1.5"
                :class="errors.paid_on ? 'border-danger-500' : ''"
            >

            <p v-if="errors.paid_on" class="mt-1 text-xs text-danger-600">
                {{ errors.paid_on }}
            </p>
        </div>

        <div>
            <label for="contribution-note" class="label">
                Note
                <span class="font-normal text-ink-faint">(optional)</span>
            </label>

            <textarea
                id="contribution-note"
                v-model="form.note"
                rows="2"
                maxlength="1000"
                class="input mt-1.5"
                placeholder="bKash transaction id, who handed it over…"
            />
        </div>

        <div class="flex justify-end gap-3 pt-1">
            <button
                type="button"
                class="btn-secondary"
                @click="emit('cancelled')"
            >
                Cancel
            </button>

            <button
                type="submit"
                class="btn-primary"
                :disabled="busy"
            >
                {{ busy ? 'Saving…' : (contribution ? 'Save changes' : 'Record it') }}
            </button>
        </div>
    </form>
</template>
