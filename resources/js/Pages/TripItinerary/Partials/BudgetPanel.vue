<script setup>
import Card from '@/Components/Card.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * What the group expects to spend, next to what it actually spent.
 *
 * The two are kept apart on purpose. The estimate is the plan and the
 * spending is the record, and the whole value of the page disappears
 * the moment one overwrites the other.
 */
const props = defineProps({
    budget: { type: Object, required: true },
    // The trip's slug, for the budget routes.
    budgetSlug: { type: String, required: true },
    categories: { type: Array, default: () => [] },
    categoryLabels: { type: Object, default: () => ({}) },
    canEdit: { type: Boolean, default: false },
});

const editing = ref(null);
const form = ref({
    estimated_amount: '',
    is_per_person: false,
    note: '',
});
const errors = ref({});
const saving = ref(false);

/**
 * The rows with something in them. An empty heading is still shown when
 * it has spending against it — an unplanned cost is exactly what this
 * page exists to reveal.
 */
const rows = computed(() =>
    props.budget.rows.filter((row) => row.has_estimate || row.spent > 0),
);

/**
 * The headings with no estimate and no spending. They are the ones the
 * group has not thought about, so they are offered for adding.
 */
const missing = computed(() =>
    props.budget.rows.filter((row) => ! row.has_estimate && row.spent === 0),
);

watch(
    () => editing.value,
    (row) => {
        if (! row) {
            return;
        }

        // The stored amount is in the minor unit, so it is scaled back
        // for the form.
        form.value = {
            estimated_amount: row.has_estimate
                ? (row.planned / 100).toFixed(2)
                : '',
            is_per_person: row.is_per_person,
            note: row.note ?? '',
        };

        errors.value = {};
    },
);

function edit(row) {
    editing.value = row;
}

function save() {
    if (! editing.value || saving.value) {
        return;
    }

    saving.value = true;
    errors.value = {};

    const amount = form.value.estimated_amount === ''
        ? null
        : Math.round(Number(form.value.estimated_amount) * 100);

    router.post(
        route('tours.itinerary.budget.store', props.budgetSlug),
        {
            category: editing.value.category,
            estimated_amount: amount,
            is_per_person: form.value.is_per_person,
            note: form.value.note === '' ? null : form.value.note,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                editing.value = null;
            },
            onError: (received) => {
                errors.value = received;
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}

function remove(row) {
    // A DELETE has no data argument of its own — the body travels in
    // the options, under `data`. The server needs the category to know
    // which estimate to take away.
    router.delete(route('tours.itinerary.budget.destroy', props.budgetSlug), {
        data: { category: row.category },
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <Card>
        <h2 class="section-title">Budget</h2>

        <p class="mt-1 text-sm text-ink-muted">
            What the group planned, next to what the trip has actually spent.
        </p>

        <dl class="mt-4 space-y-2">
            <div class="flex items-baseline justify-between gap-3">
                <dt class="text-sm text-ink-muted">Planned</dt>

                <dd class="text-sm font-semibold text-ink">
                    {{ budget.planned_total_display }}
                </dd>
            </div>

            <div class="flex items-baseline justify-between gap-3">
                <dt class="text-sm text-ink-muted">Spent</dt>

                <dd class="text-sm font-semibold text-ink">
                    {{ budget.spent_total_display }}
                </dd>
            </div>

            <div class="flex items-baseline justify-between gap-3 border-t border-line pt-2">
                <dt class="text-sm font-medium text-ink">
                    {{ budget.is_over ? 'Over by' : 'Left' }}
                </dt>

                <dd
                    class="text-sm font-bold"
                    :class="budget.is_over ? 'text-danger-600' : 'text-success-700'"
                >
                    {{ budget.is_over
                        ? budget.difference_total_display.replace('-', '')
                        : budget.difference_total_display }}
                </dd>
            </div>
        </dl>

        <ul
            v-if="rows.length"
            class="mt-4 space-y-2"
        >
            <li
                v-for="row in rows"
                :key="row.category"
                class="rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-sm font-medium text-ink">
                        {{ categoryLabels[row.category] ?? row.category }}
                    </span>

                    <span
                        v-if="row.is_over"
                        class="text-xs font-medium text-danger-600"
                    >
                        over
                    </span>
                </div>

                <div class="mt-1 flex items-baseline justify-between gap-2 text-xs">
                    <span class="text-ink-muted">
                        planned {{ row.planned_display }}
                    </span>

                    <span class="text-ink-muted">
                        spent {{ row.spent_display }}
                    </span>
                </div>

                <p
                    v-if="row.note"
                    class="mt-1 text-xs text-ink-faint"
                >
                    {{ row.note }}
                </p>

                <div
                    v-if="canEdit"
                    class="mt-2 flex gap-2"
                >
                    <button
                        type="button"
                        class="btn-secondary px-2 py-1 text-xs"
                        @click="edit(row)"
                    >
                        {{ row.has_estimate ? 'Change' : 'Add estimate' }}
                    </button>

                    <button
                        v-if="row.has_estimate"
                        type="button"
                        class="btn-secondary px-2 py-1 text-xs text-danger-600"
                        @click="remove(row)"
                    >
                        Remove
                    </button>
                </div>
            </li>
        </ul>

        <p
            v-else
            class="mt-4 rounded-lg bg-surface-sunken px-4 py-5 text-center text-sm text-ink-muted"
        >
            No budget yet. Add a heading to start planning what the trip will cost.
        </p>

        <!-- The headings nobody has thought about. -->
        <div
            v-if="canEdit && missing.length"
            class="mt-4"
        >
            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                Not planned yet
            </p>

            <div class="mt-2 flex flex-wrap gap-2">
                <button
                    v-for="row in missing"
                    :key="row.category"
                    type="button"
                    class="btn-secondary px-2 py-1 text-xs"
                    @click="edit(row)"
                >
                    {{ categoryLabels[row.category] ?? row.category }}
                </button>
            </div>
        </div>

        <!-- The estimate form, inline. -->
        <div
            v-if="editing"
            class="mt-4 rounded-lg border border-brand-200 bg-brand-50/40 p-3"
        >
            <p class="text-sm font-medium text-ink">
                {{ categoryLabels[editing.category] ?? editing.category }}
            </p>

            <div class="mt-3 space-y-3">
                <div>
                    <label for="budget-amount" class="label">
                        Estimated amount
                    </label>

                    <input
                        id="budget-amount"
                        v-model="form.estimated_amount"
                        type="number"
                        min="0"
                        step="0.01"
                        placeholder="5000"
                        class="input mt-1.5"
                        :class="errors.estimated_amount ? 'border-danger-600' : ''"
                    >

                    <p v-if="errors.estimated_amount" class="mt-1 text-xs text-danger-600">
                        {{ errors.estimated_amount }}
                    </p>
                </div>

                <label class="flex items-center gap-2 text-sm text-ink-muted">
                    <input
                        v-model="form.is_per_person"
                        type="checkbox"
                        class="rounded border-line-strong text-brand-600 focus:ring-brand-500"
                    >

                    This is per person
                </label>

                <div>
                    <label for="budget-note" class="label">
                        Note
                    </label>

                    <input
                        id="budget-note"
                        v-model="form.note"
                        type="text"
                        maxlength="500"
                        placeholder="Roughly what the bus costs"
                        class="input mt-1.5"
                    >
                </div>
            </div>

            <div class="mt-3 flex gap-2">
                <button
                    type="button"
                    class="btn-primary px-3 py-1.5 text-xs"
                    :disabled="saving"
                    @click="save"
                >
                    Save
                </button>

                <button
                    type="button"
                    class="btn-secondary px-3 py-1.5 text-xs"
                    @click="editing = null"
                >
                    Cancel
                </button>
            </div>
        </div>
    </Card>
</template>
