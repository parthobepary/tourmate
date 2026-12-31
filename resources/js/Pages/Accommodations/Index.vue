<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AccommodationCard from '@/Pages/Accommodations/Partials/AccommodationCard.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

/**
 * The accommodation search.
 *
 * The filters live in the URL, so a search can be shared as a link and
 * survives a refresh — the same rule the browse page and the bus
 * search follow.
 */
const props = defineProps({
    listings: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    destinations: { type: Array, default: () => [] },
    localities: { type: Array, default: () => [] },
    types: { type: Object, default: () => ({}) },
    amenities: { type: Object, default: () => ({}) },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const form = reactive({
    destination: props.filters.destination ?? '',
    locality: props.filters.locality ?? '',
    type: props.filters.type ?? '',
    capacity: props.filters.capacity ?? '',
    budget: props.filters.budget ?? '',
    amenities: [...(props.filters.amenities ?? [])],
});

const searching = ref(false);
const showFilters = ref(Boolean(
    props.filters.destination
    || props.filters.locality
    || props.filters.type
    || props.filters.capacity
    || props.filters.budget
    || props.filters.amenities?.length,
));

function toggleAmenity(amenity) {
    const index = form.amenities.indexOf(amenity);

    if (index === -1) {
        form.amenities.push(amenity);
    } else {
        form.amenities.splice(index, 1);
    }
}

function search() {
    if (searching.value) {
        return;
    }

    searching.value = true;

    router.get(
        route('accommodations.index'),
        {
            destination: form.destination || null,
            locality: form.locality || null,
            type: form.type || null,
            capacity: form.capacity || null,
            budget: form.budget || null,
            amenities: form.amenities.length ? form.amenities.join(',') : null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => { searching.value = false; },
        },
    );
}

function reset() {
    form.destination = '';
    form.locality = '';
    form.type = '';
    form.capacity = '';
    form.budget = '';
    form.amenities = [];

    search();
}
</script>

<template>
    <Head title="Find a place to stay" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Find a place to stay"
                description="Hotels, resorts, homestays and hostels. Prices are shown only once a moderator has checked them."
                width="max-w-6xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <!-- The search. -->
                <form
                    class="rounded-card border border-line bg-surface-card p-4"
                    @submit.prevent="search"
                >
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="destination" class="block text-sm font-medium text-ink">
                                Destination
                            </label>
                            <select
                                id="destination"
                                v-model="form.destination"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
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
                            <label for="locality" class="block text-sm font-medium text-ink">
                                Town or area
                            </label>
                            <select
                                id="locality"
                                v-model="form.locality"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                                <option value="">Anywhere</option>
                                <option
                                    v-for="locality in localities"
                                    :key="locality"
                                    :value="locality"
                                >
                                    {{ locality }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="type" class="block text-sm font-medium text-ink">
                                Kind of place
                            </label>
                            <select
                                id="type"
                                v-model="form.type"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                                <option value="">Any kind</option>
                                <option
                                    v-for="(label, value) in types"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="capacity" class="block text-sm font-medium text-ink">
                                Sleeps at least
                            </label>
                            <input
                                id="capacity"
                                v-model="form.capacity"
                                type="number"
                                min="1"
                                placeholder="4"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                        </div>
                    </div>

                    <!-- The budget. It filters on the lowest price of the
                         range, because a place whose cheapest room is
                         over budget cannot work for the group. -->
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="budget" class="block text-sm font-medium text-ink">
                                Budget per night (BDT)
                            </label>
                            <input
                                id="budget"
                                v-model="form.budget"
                                type="number"
                                min="0"
                                step="100"
                                placeholder="5000"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                        </div>
                    </div>

                    <!-- The amenities. -->
                    <div class="mt-4 border-t border-line pt-4">
                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center gap-1.5 rounded-lg px-2 text-sm font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink"
                            :aria-expanded="showFilters"
                            @click="showFilters = ! showFilters"
                        >
                            <span aria-hidden="true">▾</span>
                            What it must have
                        </button>

                        <div
                            v-if="showFilters"
                            class="mt-3 flex flex-wrap gap-2"
                        >
                            <button
                                v-for="(label, value) in amenities"
                                :key="value"
                                type="button"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium transition-colors"
                                :class="form.amenities.includes(value)
                                    ? 'bg-brand-600 text-white'
                                    : 'bg-surface-sunken text-ink-muted hover:text-ink'"
                                :aria-pressed="form.amenities.includes(value)"
                                @click="toggleAmenity(value)"
                            >
                                {{ label }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            class="inline-flex min-h-[2.75rem] items-center justify-center rounded-lg bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                            :disabled="searching"
                        >
                            {{ searching ? 'Searching…' : 'Search' }}
                        </button>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.75rem] items-center justify-center rounded-lg px-4 text-sm font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink"
                            @click="reset"
                        >
                            Clear filters
                        </button>
                    </div>
                </form>

                <!-- The results. -->
                <div v-if="listings.length" class="space-y-3">
                    <p class="text-xs text-ink-muted">
                        {{ listings.length }} place{{ listings.length === 1 ? '' : 's' }} found.
                    </p>

                    <AccommodationCard
                        v-for="listing in listings"
                        :key="listing.id"
                        :listing="listing"
                    />
                </div>

                <EmptyState
                    v-else
                    title="No places to stay found"
                    description="Try a different destination, or clear the filters to see everywhere we know about."
                />
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav />

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <PageHeader
                    title="Find a place to stay"
                    description="Hotels, resorts, homestays and hostels. Prices are shown only once a moderator has checked them."
                />

                <form
                    class="rounded-card border border-line bg-surface-card p-4"
                    @submit.prevent="search"
                >
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="destination" class="block text-sm font-medium text-ink">
                                Destination
                            </label>
                            <select
                                id="destination"
                                v-model="form.destination"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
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
                            <label for="locality" class="block text-sm font-medium text-ink">
                                Town or area
                            </label>
                            <select
                                id="locality"
                                v-model="form.locality"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                                <option value="">Anywhere</option>
                                <option
                                    v-for="locality in localities"
                                    :key="locality"
                                    :value="locality"
                                >
                                    {{ locality }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="type" class="block text-sm font-medium text-ink">
                                Kind of place
                            </label>
                            <select
                                id="type"
                                v-model="form.type"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                                <option value="">Any kind</option>
                                <option
                                    v-for="(label, value) in types"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="capacity" class="block text-sm font-medium text-ink">
                                Sleeps at least
                            </label>
                            <input
                                id="capacity"
                                v-model="form.capacity"
                                type="number"
                                min="1"
                                placeholder="4"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                        </div>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="budget" class="block text-sm font-medium text-ink">
                                Budget per night (BDT)
                            </label>
                            <input
                                id="budget"
                                v-model="form.budget"
                                type="number"
                                min="0"
                                step="100"
                                placeholder="5000"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                        </div>
                    </div>

                    <div class="mt-4 border-t border-line pt-4">
                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center gap-1.5 rounded-lg px-2 text-sm font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink"
                            :aria-expanded="showFilters"
                            @click="showFilters = ! showFilters"
                        >
                            <span aria-hidden="true">▾</span>
                            What it must have
                        </button>

                        <div
                            v-if="showFilters"
                            class="mt-3 flex flex-wrap gap-2"
                        >
                            <button
                                v-for="(label, value) in amenities"
                                :key="value"
                                type="button"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium transition-colors"
                                :class="form.amenities.includes(value)
                                    ? 'bg-brand-600 text-white'
                                    : 'bg-surface-sunken text-ink-muted hover:text-ink'"
                                :aria-pressed="form.amenities.includes(value)"
                                @click="toggleAmenity(value)"
                            >
                                {{ label }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            class="inline-flex min-h-[2.75rem] items-center justify-center rounded-lg bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                            :disabled="searching"
                        >
                            {{ searching ? 'Searching…' : 'Search' }}
                        </button>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.75rem] items-center justify-center rounded-lg px-4 text-sm font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink"
                            @click="reset"
                        >
                            Clear filters
                        </button>
                    </div>
                </form>

                <div v-if="listings.length" class="space-y-3">
                    <p class="text-xs text-ink-muted">
                        {{ listings.length }} place{{ listings.length === 1 ? '' : 's' }} found.
                    </p>

                    <AccommodationCard
                        v-for="listing in listings"
                        :key="listing.id"
                        :listing="listing"
                    />
                </div>

                <EmptyState
                    v-else
                    title="No places to stay found"
                    description="Try a different destination, or clear the filters to see everywhere we know about."
                />
            </div>
        </div>
    </div>
</template>
