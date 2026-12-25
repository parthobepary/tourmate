<script setup>
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * The form that records an expense.
 *
 * The same form is used to add a new expense and to change an existing
 * one — the only difference is the action and the title, so there is
 * one set of rules instead of two that can drift apart.
 */
const props = defineProps({
    // The trip the expense belongs to.
    tourSlug: { type: String, required: true },
    // The people the expense may be split between.
    members: { type: Array, default: () => [] },
    // The categories the server accepts.
    categories: { type: Array, default: () => [] },
    // The currency of the trip. An expense is always in the trip's own
    // currency, so the picker is fixed rather than free.
    currency: { type: String, required: true },
    // The expense being changed, or null when a new one is being added.
    expense: { type: Object, default: null },
});

const emit = defineEmits(['saved', 'cancelled']);

/**
 * The category labels. The server sends the keys; the words live here so
 * the page reads like English rather than like a database column.
 */
const categoryLabels = {
    transport: 'Transport',
    accommodation: 'Stay',
    food: 'Food',
    tickets: 'Tickets',
    shopping: 'Shopping',
    other: 'Other',
};

const blank = () => ({
    title: '',
    // The amount is entered in whole units — what a person would write
    // down — and the server converts it to minor units.
    amount: '',
    paid_from_fund: false,
    category: 'transport',
    spent_on: new Date().toISOString().slice(0, 10),
    note: '',
    receipt: null,
    remove_receipt: false,
    participants: props.members.map((member) => member.id),
});

const form = ref(blank());

const busy = ref(false);
const errors = ref({});
const fileInput = ref(null);

watch(
    () => props.expense,
    (expense) => {
        if (! expense) {
            form.value = blank();
        } else {
            form.value = {
                title: expense.title,
                amount: expense.amount_value,
                category: expense.category,
                paid_from_fund: Boolean(expense.paid_from_fund),
                spent_on: expense.spent_on,
                note: expense.note ?? '',
                receipt: null,
                remove_receipt: false,
                participants: expense.participants.map((participant) => participant.user_id),
            };
        }

        errors.value = {};
    },
    { immediate: true },
);

/**
 * The receipt's name. A file is not sent through `useForm` here — the
 * form is posted as multipart and the file is picked straight off the
 * input, so the name is all that is needed for the label.
 */
const receiptName = computed(() => {
    if (form.value.receipt) {
        return form.value.receipt.name;
    }

    return props.expense?.receipt_name ?? null;
});

const amount = computed(() => {
    const value = Number.parseFloat(form.value.amount);

    return Number.isFinite(value) ? value : 0;
});

/**
 * What each person's share works out at. The remainder is spread over the
 * first shares, which is what the server does too — so the preview and
 * the stored record agree.
 */
const shares = computed(() => {
    const count = form.value.participants.length;

    if (count === 0 || amount.value <= 0) {
        return [];
    }

    const minor = Math.round(amount.value * 100);
    const base = Math.floor(minor / count);
    const remainder = minor % count;

    return form.value.participants.map((_, index) => base + (index < remainder ? 1 : 0));
});

function toggleParticipant(id) {
    const list = form.value.participants;

    form.value.participants = list.includes(id)
        ? list.filter((participant) => participant !== id)
        : [...list, id];
}

function allSelected() {
    return form.value.participants.length === props.members.length;
}

function selectAll() {
    form.value.participants = allSelected()
        ? []
        : props.members.map((member) => member.id);
}

function pickReceipt(event) {
    form.value.receipt = event.target.files?.[0] ?? null;
}

function clearReceipt() {
    form.value.receipt = null;
    form.value.remove_receipt = Boolean(props.expense?.receipt_path);

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function submit() {
    if (busy.value) {
        return;
    }

    busy.value = true;
    errors.value = {};

    // The file is sent outside the JSON body, because the request has
    // to be multipart to carry it.
    const payload = {
        title: form.value.title,
        amount: form.value.amount,
        category: form.value.category,
        paid_from_fund: form.value.paid_from_fund ? 1 : 0,
        spent_on: form.value.spent_on,
        note: form.value.note,
        participants: form.value.participants,
        remove_receipt: form.value.remove_receipt ? 1 : 0,
    };

    const url = props.expense
        ? route('tours.expenses.update', [props.tourSlug, props.expense.id])
        : route('tours.expenses.store', props.tourSlug);

    const options = {
        preserveScroll: true,
        preserveState: true,
        forceFormData: true,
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

    // The request is always multipart. It has to be, because the
    // receipt is a file, and the two paths are easier to keep in step
    // when they are the same request.
    const data = new FormData();
    data.append('title', payload.title);
    data.append('amount', payload.amount);
    data.append('category', payload.category);
    data.append('paid_from_fund', payload.paid_from_fund);
    data.append('spent_on', payload.spent_on);
    data.append('note', payload.note);
    data.append('remove_receipt', payload.remove_receipt);

    // The participants are an array, so each id is appended on its own.
    // Appending the array itself would send the word "Array".
    for (const id of payload.participants) {
        data.append('participants[]', id);
    }

    if (form.value.receipt) {
        data.append('receipt', form.value.receipt);
    }

    if (props.expense) {
        data.append('_method', 'PATCH');
    }

    // Inertia sends a real POST with the _method field, so the server
    // sees the PATCH it expects.
    router.post(url, data, options);
}
</script>

<template>
    <form
        class="space-y-5"
        @submit.prevent="submit"
    >
        <div>
            <label for="expense-title" class="label">What was it for?</label>

            <input
                id="expense-title"
                v-model="form.title"
                type="text"
                maxlength="200"
                placeholder="Bus tickets to Cox's Bazar"
                class="input mt-1.5"
                :class="errors.title ? 'border-danger-500' : ''"
            >

            <p v-if="errors.title" class="mt-1 text-xs text-danger-600">
                {{ errors.title }}
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="expense-amount" class="label">
                    Amount ({{ currency }})
                </label>

                <input
                    id="expense-amount"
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
                <label for="expense-category" class="label">Category</label>

                <select
                    id="expense-category"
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
            <label for="expense-date" class="label">Date</label>

            <input
                id="expense-date"
                v-model="form.spent_on"
                type="date"
                class="input mt-1.5"
                :class="errors.spent_on ? 'border-danger-500' : ''"
            >

            <p v-if="errors.spent_on" class="mt-1 text-xs text-danger-600">
                {{ errors.spent_on }}
            </p>
        </div>

        <!-- Where the money came from. -->
        <label
            class="flex gap-3 rounded-lg border border-line bg-surface-sunken/50 p-3"
            for="expense-from-fund"
        >
            <input
                id="expense-from-fund"
                v-model="form.paid_from_fund"
                type="checkbox"
                class="mt-0.5 size-4 shrink-0 rounded border-line text-brand-600"
            >

            <span class="min-w-0">
                <span class="block text-sm font-medium text-ink">
                    Paid from the group fund
                </span>

                <span class="mt-0.5 block text-xs text-ink-muted">
                    Tick this when the money came out of the pot the group
                    has already collected. Nobody is owed for it — everyone
                    was credited when they handed their money in.
                </span>
            </span>
        </label>

        <div>
            <label for="expense-note" class="label">
                Note
                <span class="font-normal text-ink-faint">(optional)</span>
            </label>

            <textarea
                id="expense-note"
                v-model="form.note"
                rows="2"
                maxlength="1000"
                class="input mt-1.5"
            ></textarea>
        </div>

        <!-- The receipt. -->
        <div>
            <span class="label">Receipt</span>

            <div class="mt-1.5 flex flex-wrap items-center gap-3">
                <label
                    class="btn-secondary cursor-pointer"
                    for="expense-receipt"
                >
                    {{ receiptName ? 'Replace receipt' : 'Attach a receipt' }}
                </label>

                <input
                    id="expense-receipt"
                    ref="fileInput"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                    class="sr-only"
                    @change="pickReceipt"
                >

                <span
                    v-if="receiptName"
                    class="inline-flex min-w-0 items-center gap-2 text-sm text-ink-muted"
                >
                    <span class="truncate">{{ receiptName }}</span>

                    <button
                        type="button"
                        class="inline-flex min-h-[2rem] shrink-0 items-center text-xs font-medium text-danger-600 hover:text-danger-700"
                        @click="clearReceipt"
                    >
                        Remove
                    </button>
                </span>

                <span v-else-if="form.receipt" class="text-sm text-ink-muted">
                    {{ form.receipt.name }}
                </span>
            </div>

            <p class="hint">
                A photo of the ticket or the till slip. It is stored
                privately — only the people on this trip can open it.
            </p>
        </div>

        <!-- Who it is split between. -->
        <div>
            <div class="flex items-center justify-between gap-3">
                <span class="label">Split between</span>

                <button
                    type="button"
                    class="inline-flex min-h-[2rem] items-center text-xs font-medium text-brand-700 hover:text-brand-800"
                    @click="selectAll"
                >
                    {{ allSelected() ? 'Clear all' : 'Select everyone' }}
                </button>
            </div>

            <ul class="mt-2 grid gap-2 sm:grid-cols-2">
                <li v-for="member in members" :key="member.id">
                    <label
                        class="flex min-h-[2.5rem] cursor-pointer items-center gap-2.5 rounded-lg border border-line bg-surface-card px-3 py-2"
                    >
                        <input
                            type="checkbox"
                            :checked="form.participants.includes(member.id)"
                            class="rounded border-line text-brand-600 focus:ring-brand-500"
                            @change="toggleParticipant(member.id)"
                        >

                        <span class="min-w-0 flex-1 truncate text-sm text-ink">
                            {{ member.name }}
                        </span>

                        <span
                            v-if="shares.length && form.participants.includes(member.id)"
                            class="shrink-0 text-xs font-medium text-ink-muted"
                        >
                            {{ (shares[form.participants.indexOf(member.id)] / 100).toFixed(2) }}
                        </span>
                    </label>
                </li>
            </ul>

            <p v-if="errors.participants" class="mt-1 text-xs text-danger-600">
                {{ errors.participants }}
            </p>

            <p v-if="form.participants.length === 0" class="mt-1 text-xs text-danger-600">
                Choose at least one person on the trip to split this between.
            </p>
        </div>

        <div class="flex items-center gap-3 border-t border-line pt-4">
            <button
                type="submit"
                class="btn-primary"
                :disabled="busy || form.participants.length === 0"
            >
                {{ busy ? 'Saving…' : (expense ? 'Save changes' : 'Add expense') }}
            </button>

            <button
                type="button"
                class="btn-ghost"
                :disabled="busy"
                @click="emit('cancelled')"
            >
                Cancel
            </button>
        </div>
    </form>
</template>
