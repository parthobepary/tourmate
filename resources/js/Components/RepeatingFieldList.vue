<script setup>
import { ref } from 'vue';

/**
 * The base of every repeating section in the composer.
 *
 * Each row carries a client-only `_key` so Vue does not reuse a row's
 * DOM when a middle row is removed. The key is stripped on the server,
 * so it never reaches the database.
 */
const props = defineProps({
    // The form's array field — 'checklist', 'places', 'tasks', 'itinerary'.
    field: { type: String, required: true },
    // A blank row of the right shape.
    blank: { type: Object, required: true },
    // The dotted error key prefix — 'checklist'.
    errorPrefix: { type: String, required: true },
    label: { type: String, default: 'Add another' },
    // The placeholder for the row's main input.
    placeholder: { type: String, default: '' },
});

const rows = defineModel({ type: Array, required: true });

// The errors the server sent back for this section.
const errors = defineModel('errors', { type: Object, default: () => ({}) });

let nextKey = 0;

// A row that already has an id keeps it; a new one gets a fresh key.
function newRow() {
    const id = props.blank.id ?? null;

    return {
        ...props.blank,
        id,
        _key: id ?? `new-${nextKey++}`,
    };
}

function add() {
    rows.value = [...rows.value, newRow()];
}

function remove(index) {
    rows.value = rows.value.filter((_, position) => position !== index);
}

/**
 * The error for one field of one row, if there is one.
 */
function errorAt(index, key) {
    return errors.value?.[`${props.errorPrefix}.${index}.${key}`] ?? null;
}
</script>

<template>
    <div class="space-y-3">
        <p
            v-if="rows.length === 0"
            class="rounded-lg bg-surface-sunken px-4 py-6 text-center text-sm text-ink-muted"
        >
            Nothing here yet.
        </p>

        <div
            v-for="(row, index) in rows"
            :key="row._key"
            class="rounded-lg border border-line bg-surface-card p-3"
        >
            <slot
                :row="row"
                :index="index"
                :error="(key) => errorAt(index, key)"
                :remove="() => remove(index)"
            />
        </div>

        <button
            type="button"
            class="btn-secondary w-full"
            @click="add"
        >
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>

            {{ label }}
        </button>
    </div>
</template>
