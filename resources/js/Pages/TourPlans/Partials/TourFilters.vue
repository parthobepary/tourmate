<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { useTourFilters } from '@/Composables/useTourFilters';
import { computed, ref, toRef } from 'vue';

const props = defineProps({
    filters: {
        type: Object,
        required: true,
    },
    destinations: {
        type: Array,
        default: () => [],
    },
    // The kinds of trip, so the filter can offer a list.
    tripTypes: {
        type: Object,
        default: () => ({}),
    },
});

const { query, hasFilters, apply, set, setNow, reset } = useTourFilters(toRef(props, 'filters'));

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
        @submit.prevent="apply"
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
                    id="filter-q"
                    v-model="query.q"
                    type="search"
                    placeholder="Title, destination or details"
                    class="h-10 w-full rounded-full border-0 bg-surface-sunken pl-10 pr-4 text-[15px] text-ink placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-brand-500"
                    aria-label="Search"
                    @input="set('q', query.q)"
                />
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
                <label for="filter-budget-min" class="label">
                    Minimum budget (BDT)
                </label>

                <input
                    id="filter-budget-min"
                    v-model="query.budget_min"
                    type="number"
                    min="0"
                    step="500"
                    placeholder="Any budget"
                    class="input mt-1.5"
                    @change="setNow('budget_min', query.budget_min)"
                />
            </div>

            <div>
                <label for="filter-type" class="label">Kind of trip</label>

                <select
                    id="filter-type"
                    v-model="query.trip_type"
                    class="input mt-1.5"
                    @change="setNow('trip_type', query.trip_type)"
                >
                    <option value="">Any kind</option>

                    <option
                        v-for="(label, value) in tripTypes"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>

            <div>
                <label for="filter-seats" class="label">Seats still free</label>

                <input
                    id="filter-seats"
                    v-model="query.min_seats"
                    type="number"
                    min="1"
                    max="30"
                    placeholder="Any"
                    class="input mt-1.5"
                    @change="setNow('min_seats', query.min_seats)"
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
            v-show="open"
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
