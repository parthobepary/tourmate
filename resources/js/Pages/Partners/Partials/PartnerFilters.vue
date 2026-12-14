<script setup>
defineProps({
    filters: {
        type: Object,
        required: true,
    },
    travelStyles: {
        type: Object,
        default: () => ({}),
    },
    paces: {
        type: Object,
        default: () => ({}),
    },
    interests: {
        type: Array,
        default: () => [],
    },
    cities: {
        type: Array,
        default: () => [],
    },
    // The live form state, shared with the page so the composable owns
    // it and the page does not.
    query: {
        type: Object,
        required: true,
    },
    hasFilters: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['apply', 'set', 'set-now', 'reset']);
</script>

<template>
    <form
        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
        @submit.prevent="emit('apply')"
    >
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="partner-q" class="label">Search</label>

                <input
                    id="partner-q"
                    v-model="query.q"
                    type="search"
                    placeholder="Name or city"
                    class="input mt-1.5"
                    @input="emit('set', 'q', query.q)"
                >
            </div>

            <div>
                <label for="partner-style" class="label">Travel style</label>

                <select
                    id="partner-style"
                    v-model="query.travel_style"
                    class="input mt-1.5"
                    @change="emit('set-now', 'travel_style', query.travel_style)"
                >
                    <option value="">Any style</option>

                    <option
                        v-for="(label, value) in travelStyles"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>

            <div>
                <label for="partner-pace" class="label">Pace</label>

                <select
                    id="partner-pace"
                    v-model="query.pace"
                    class="input mt-1.5"
                    @change="emit('set-now', 'pace', query.pace)"
                >
                    <option value="">Any pace</option>

                    <option
                        v-for="(label, value) in paces"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>

            <div>
                <label for="partner-budget-min" class="label">
                    Minimum budget (BDT)
                </label>

                <input
                    id="partner-budget-min"
                    v-model="query.budget_min"
                    type="number"
                    min="0"
                    step="500"
                    placeholder="Any budget"
                    class="input mt-1.5"
                    @change="emit('set-now', 'budget_min', query.budget_min)"
                >
            </div>

            <div>
                <label for="partner-budget-max" class="label">
                    Maximum budget (BDT)
                </label>

                <input
                    id="partner-budget-max"
                    v-model="query.budget_max"
                    type="number"
                    min="0"
                    step="500"
                    placeholder="Any budget"
                    class="input mt-1.5"
                    @change="emit('set-now', 'budget_max', query.budget_max)"
                >
            </div>

            <div>
                <label for="partner-interest" class="label">Interest</label>

                <select
                    id="partner-interest"
                    v-model="query.interest"
                    class="input mt-1.5"
                    @change="emit('set-now', 'interest', query.interest)"
                >
                    <option value="">Any interest</option>

                    <option
                        v-for="interest in interests"
                        :key="interest"
                        :value="interest"
                    >
                        {{ interest }}
                    </option>
                </select>
            </div>

            <div>
                <label for="partner-city" class="label">City</label>

                <select
                    id="partner-city"
                    v-model="query.city"
                    class="input mt-1.5"
                    @change="emit('set-now', 'city', query.city)"
                >
                    <option value="">Anywhere</option>

                    <option
                        v-for="city in cities"
                        :key="city"
                        :value="city"
                    >
                        {{ city }}
                    </option>
                </select>
            </div>
        </div>

        <div
            class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4"
        >
            <button
                v-if="hasFilters"
                type="button"
                class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                @click="emit('reset')"
            >
                Clear all filters
            </button>

            <span v-else />

            <button type="submit" class="btn-primary">
                Search
            </button>
        </div>
    </form>
</template>
