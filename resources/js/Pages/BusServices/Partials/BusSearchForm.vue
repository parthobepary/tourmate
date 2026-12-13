<script setup>
/**
 * The bus search form.
 */
defineProps({
    query: { type: Object, required: true },
    terminals: { type: Array, default: () => [] },
    classOptions: { type: Array, default: () => [] },
});

const emit = defineEmits(['apply', 'reset']);
</script>

<template>
    <form
        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
        @submit.prevent="emit('apply')"
    >
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="bus-from" class="label">From</label>

                <input
                    id="bus-from"
                    v-model="query.from"
                    type="text"
                    list="bus-terminals"
                    placeholder="Dhaka"
                    class="input mt-1.5"
                >
            </div>

            <div>
                <label for="bus-to" class="label">To</label>

                <input
                    id="bus-to"
                    v-model="query.to"
                    type="text"
                    list="bus-terminals"
                    placeholder="Chattogram"
                    class="input mt-1.5"
                >
            </div>

            <datalist id="bus-terminals">
                <option
                    v-for="terminal in terminals"
                    :key="terminal"
                    :value="terminal"
                />
            </datalist>

            <div>
                <label for="bus-date" class="label">Travel date</label>

                <input
                    id="bus-date"
                    v-model="query.date"
                    type="date"
                    class="input mt-1.5"
                >
            </div>

            <div>
                <label for="bus-class" class="label">Class</label>

                <select
                    id="bus-class"
                    v-model="query.class"
                    class="input mt-1.5"
                >
                    <option
                        v-for="option in classOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
        </div>

        <div class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4">
            <button
                type="button"
                class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                @click="emit('reset')"
            >
                Clear
            </button>

            <button type="submit" class="btn-primary">
                Search
            </button>
        </div>
    </form>
</template>
