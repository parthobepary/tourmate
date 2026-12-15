<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed, ref } from 'vue';
const props = defineProps({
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

const open = ref(false);

// How many filters are set, so a closed panel still says it is at work.
const activeCount = computed(() => Object.entries(props.filters).filter(
    ([key, value]) => ! ['q', 'status', 'only_open'].includes(key)
        && value !== null && value !== '' && value !== undefined && value !== false,
).length);
</script>

<template>
    <form
        class="rounded-card bg-surface-card p-3 shadow-card"
        @submit.prevent="emit('apply')"
    >
        <!-- The search is always there; the rest opens when it is asked
             for, so the results are not pushed off the screen. -->
        <div class="flex items-center gap-2">
            <div class="relative min-w-0 flex-1">
                <AppIcon
                    name="search"
                    class="pointer-events-none absolute left-3.5 top-1/2 !size-4 -translate-y-1/2 text-ink-muted"
                />

                <input
                    id="partner-q"
                    v-model="query.q"
                    type="search"
                    placeholder="Name or city"
                    class="h-10 w-full rounded-full border-0 bg-surface-sunken pl-10 pr-4 text-[15px] text-ink placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-brand-500"
                    aria-label="Search"
                    @input="emit('set', 'q', query.q)"
                >
            </div>

            <button
                type="button"
                class="btn shrink-0"
                :class="open || activeCount > 0 ? 'bg-brand-50 text-brand-700' : 'bg-line text-ink hover:bg-line-strong'"
                :aria-expanded="open"
                @click="open = ! open"
            >
                <AppIcon name="settings" class="!size-5" />
                Filters
                <span v-if="activeCount > 0">({{ activeCount }})</span>
            </button>
        </div>

        <div
            v-show="open"
            class="mt-4 grid gap-4 border-t border-line pt-4 sm:grid-cols-2 lg:grid-cols-3"
        >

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
            v-show="open"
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
