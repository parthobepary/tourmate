<script setup>
import { computed } from 'vue';

/**
 * The trip's budget estimates in the composer.
 *
 * An estimate is what the group *expects* to spend. It is kept apart
 * from the money the trip actually spends — the two are compared on the
 * budget page, never merged.
 */
const rows = defineModel({ type: Array, required: true });
const errors = defineModel('errors', { type: Object, default: () => ({}) });

const props = defineProps({
    categories: { type: Array, default: () => [] },
});

/**
 * The categories in the order they are shown, and the ones already in
 * the list.
 */
const available = computed(() => {
    const used = rows.value.map((row) => row.category);

    return props.categories.filter((category) => ! used.includes(category));
});

function add(category) {
    rows.value = [
        ...rows.value,
        {
            id: null,
            category,
            estimated_amount: '',
            is_per_person: false,
            note: '',
            _key: `budget-${category}`,
        },
    ];
}

function remove(index) {
    rows.value = rows.value.filter((_, position) => position !== index);
}

function errorAt(index, key) {
    return errors.value?.[`budget_estimates.${index}.${key}`] ?? null;
}
</script>

<template>
    <div class="space-y-3">
        <p
            v-if="rows.length === 0"
            class="rounded-lg bg-surface-sunken px-4 py-5 text-center text-sm text-ink-muted"
        >
            No budget planned yet.
        </p>

        <div
            v-for="(row, index) in rows"
            :key="row._key ?? row.id ?? row.category"
            class="rounded-lg border border-line bg-surface-card p-3"
        >
            <div class="flex items-start gap-2">
                <div class="min-w-0 flex-1 space-y-2">
                    <div>
                        <label class="label" :for="`budget-category-${index}`">Heading</label>

                        <select
                            :id="`budget-category-${index}`"
                            v-model="row.category"
                            class="input mt-1.5"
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

                    <div>
                        <label class="label" :for="`budget-amount-${index}`">Estimated amount</label>

                        <input
                            :id="`budget-amount-${index}`"
                            v-model="row.estimated_amount"
                            type="number"
                            min="0"
                            step="0.01"
                            placeholder="5000"
                            class="input mt-1.5"
                            :class="errorAt(index, 'estimated_amount') ? 'border-danger-600' : ''"
                        >

                        <p v-if="errorAt(index, 'estimated_amount')" class="text-xs text-danger-600">
                            {{ errorAt(index, 'estimated_amount') }}
                        </p>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-ink-muted">
                        <input
                            v-model="row.is_per_person"
                            type="checkbox"
                            class="rounded border-line-strong text-brand-600 focus:ring-brand-500"
                        >

                        This is per person
                    </label>

                    <input
                        v-model="row.note"
                        type="text"
                        maxlength="500"
                        placeholder="A note (optional)"
                        class="input"
                    >
                </div>

                <button
                    type="button"
                    class="btn-secondary shrink-0 px-2.5"
                    :aria-label="`Remove the ${row.category} estimate`"
                    @click="remove(index)"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div
            v-if="available.length"
            class="flex flex-wrap gap-2"
        >
            <button
                v-for="category in available"
                :key="category"
                type="button"
                class="btn-secondary px-3 py-1.5 text-xs"
                @click="add(category)"
            >
                Add {{ category }}
            </button>
        </div>
    </div>
</template>
