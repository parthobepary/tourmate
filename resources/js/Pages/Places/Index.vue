<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PlaceCard from '@/Pages/Places/Partials/PlaceCard.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    query: { type: String, default: '' },
    locality: { type: String, default: '' },
    places: { type: Array, default: () => [] },
    // Whether a provider is configured. Without one the search only
    // reaches the places the app already knows about.
    hasProvider: { type: Boolean, default: false },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const form = reactive({
    q: props.query,
    locality: props.locality,
});

const searching = ref(false);

function search() {
    if (searching.value) {
        return;
    }

    searching.value = true;

    router.get(
        route('places.index'),
        { q: form.q || null, locality: form.locality || null },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => { searching.value = false; },
        },
    );
}
</script>

<template>
    <Head title="Find a place" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Find a place"
                description="Search for somewhere to visit. Places a provider confirmed carry their position; places somebody wrote do not."
                width="max-w-6xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl page-gutter space-y-6">
                <!-- The search. -->
                <form
                    class="rounded-lg border border-line bg-surface-card p-4"
                    @submit.prevent="search"
                >
                    <div class="grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
                        <div>
                            <label for="q" class="block text-sm font-medium text-ink">
                                What are you looking for?
                            </label>
                            <input
                                id="q"
                                v-model="form.q"
                                type="search"
                                placeholder="A temple, a viewpoint, a station…"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                        </div>

                        <div>
                            <label for="locality" class="block text-sm font-medium text-ink">
                                Near
                            </label>
                            <input
                                id="locality"
                                v-model="form.locality"
                                type="text"
                                placeholder="City or town"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                        </div>

                        <div class="flex items-end">
                            <button
                                type="submit"
                                class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60 sm:w-auto"
                                :disabled="searching"
                            >
                                {{ searching ? 'Searching…' : 'Search' }}
                            </button>
                        </div>
                    </div>

                    <p
                        v-if="! hasProvider"
                        class="mt-3 rounded-lg bg-surface-sunken px-3 py-2 text-xs text-ink-muted"
                    >
                        No place provider is set up on this server, so the search only reaches
                        the places the app already knows about.
                    </p>
                </form>

                <!-- The results. -->
                <div v-if="places.length" class="space-y-3">
                    <PlaceCard
                        v-for="place in places"
                        :key="place.id"
                        :place="place"
                        :can-save="isLoggedIn"
                    />
                </div>

                <!-- Nothing found. -->
                <EmptyState
                    v-else-if="query"
                    title="No places found"
                    description="Try a shorter search, or add the town the place is in."
                />

                <!-- The empty search. -->
                <EmptyState
                    v-else
                    title="Search for a place"
                    description="Type what you are looking for — a fort, a viewpoint, a station — and we will find it."
                />
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav />

        <div class="page-body">
            <div class="mx-auto max-w-6xl page-gutter">
                <PageHeader
                    title="Find a place"
                    description="Search for somewhere to visit. Places a provider confirmed carry their position; places somebody wrote do not."
                />

                <div class="mt-6 space-y-6">
                    <form
                        class="rounded-lg border border-line bg-surface-card p-4"
                        @submit.prevent="search"
                    >
                        <div class="grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
                            <div>
                                <label for="q" class="block text-sm font-medium text-ink">
                                    What are you looking for?
                                </label>
                                <input
                                    id="q"
                                    v-model="form.q"
                                    type="search"
                                    placeholder="A temple, a viewpoint, a station…"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div>
                                <label for="locality" class="block text-sm font-medium text-ink">
                                    Near
                                </label>
                                <input
                                    id="locality"
                                    v-model="form.locality"
                                    type="text"
                                    placeholder="City or town"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div class="flex items-end">
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60 sm:w-auto"
                                    :disabled="searching"
                                >
                                    {{ searching ? 'Searching…' : 'Search' }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <div v-if="places.length" class="space-y-3">
                        <PlaceCard
                            v-for="place in places"
                            :key="place.id"
                            :place="place"
                            :can-save="false"
                        />
                    </div>

                    <EmptyState
                        v-else-if="query"
                        title="No places found"
                        description="Try a shorter search, or add the town the place is in."
                    />

                    <EmptyState
                        v-else
                        title="Search for a place"
                        description="Type what you are looking for — a fort, a viewpoint, a station — and we will find it."
                    />
                </div>
            </div>
        </div>
    </div>
</template>
