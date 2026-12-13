<script setup>
import { useTourFilters } from '@/Composables/useTourFilters';
import { toRef } from 'vue';

const props = defineProps({
    filters: {
        type: Object,
        required: true,
    },
    destinations: {
        type: Array,
        default: () => [],
    },
});

const { query, hasFilters, apply, set, setNow, reset } = useTourFilters(toRef(props, 'filters'));
</script>

<template>
    <form
        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
        @submit.prevent="apply"
    >
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="lg:col-span-1">
                <label for="filter-q" class="label">Search</label>

                <input
                    id="filter-q"
                    v-model="query.q"
                    type="search"
                    placeholder="Title, destination or details"
                    class="input mt-1.5"
                    @input="set('q', query.q)"
                />
            </div>

            <div>
                <label for="filter-destination" class="label">Destination</label>

                <select
                    id="filter-destination"
                    v-model="query.destination"
                    class="input mt-1.5"
                    @change="setNow('destination', query.destination)"
                >
                    <option value="">Anywhere</option>

                    <option
                        v-for="destination in destinations"
                        :key="destination"
                        :value="destination"
                    >
                        {{ destination }}
                    </option>
                </select>
            </div>

            <div>
                <label for="filter-budget" class="label">
                    Maximum budget (BDT)
                </label>

                <input
                    id="filter-budget"
                    v-model="query.budget_max"
                    type="number"
                    min="0"
                    step="500"
                    placeholder="Any budget"
                    class="input mt-1.5"
                    @change="setNow('budget_max', query.budget_max)"
                />
            </div>

            <div>
                <label for="filter-from" class="label">
                    Departing on or after
                </label>

                <input
                    id="filter-from"
                    v-model="query.from"
                    type="date"
                    class="input mt-1.5"
                    @change="setNow('from', query.from)"
                />
            </div>

            <div>
                <label for="filter-to" class="label">
                    Departing on or before
                </label>

                <input
                    id="filter-to"
                    v-model="query.to"
                    type="date"
                    class="input mt-1.5"
                    @change="setNow('to', query.to)"
                />
            </div>

            <div class="flex items-end">
                <label
                    class="flex min-h-[2.5rem] cursor-pointer items-center gap-2 text-sm font-medium text-ink"
                >
                    <input
                        v-model="query.status"
                        type="checkbox"
                        true-value="open"
                        false-value="all"
                        class="rounded border-line text-brand-600 focus:ring-brand-500"
                        @change="setNow('status', query.status)"
                    >
                    Only show open trips
                </label>
            </div>
        </div>

        <div
            class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4"
        >
            <button
                v-if="hasFilters"
                type="button"
                class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                @click="reset"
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
