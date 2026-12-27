<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import GuideFilters from '@/Pages/Guides/Partials/GuideFilters.vue';
import GuideCard from '@/Pages/Guides/Partials/GuideCard.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    guides: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        required: true,
    },
    destinations: {
        type: Array,
        default: () => [],
    },
    languages: {
        type: Object,
        default: () => ({}),
    },
    hasGuideListing: {
        type: Boolean,
        default: false,
    },
    specialities: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

// The form's own copy of the filters, so a field can be edited before
// the search runs.
const query = reactive({
    destination: props.filters.destination ?? '',
    language: props.filters.language ?? '',
    speciality: props.filters.speciality ?? '',
    max_rate: props.filters.max_rate ?? '',
    min_experience: props.filters.min_experience ?? '',
});

/**
 * Put one filter into the URL.
 *
 * The search lives in the URL so a result can be shared and so the
 * back button works. The request is not made on every keystroke — a
 * select changes immediately, a text field waits for the search button.
 *
 * @param {string} key
 * @param {string|number} value
 */
function set(key, value) {
    query[key] = value;

    apply();
}

function apply() {
    router.get(
        route('guides.index'),
        {
            destination: query.destination || null,
            language: query.language || null,
            speciality: query.speciality || null,
            max_rate: query.max_rate || null,
            min_experience: query.min_experience || null,
        },
        { preserveScroll: true, preserveState: true },
    );
}

function reset() {
    query.destination = '';
    query.language = '';
    query.speciality = '';
    query.max_rate = '';
    query.min_experience = '';

    apply();
}
</script>

<template>
    <Head title="Find a local guide" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Find a local guide"
                description="Guides whose listing has been approved by a moderator. Ask one to show you around."
                width="max-w-6xl"
            >
                <Link :href="route('guides.owner.index')" class="btn-primary">
                    {{ hasGuideListing ? 'My guide listing' : 'Become a guide' }}
                </Link>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <GuideFilters
                    :filters="filters"
                    :destinations="destinations"
                    :languages="languages"
                    :specialities="specialities"
                    @apply="apply"
                    @set="set"
                    @reset="reset"
                />

                <div v-if="guides.length === 0">
                    <EmptyState
                        title="No guides match that yet"
                        description="Try a different destination, or clear the filters."
                    />
                </div>

                <div
                    v-else
                    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <GuideCard
                        v-for="guide in guides"
                        :key="guide.id"
                        :guide="guide"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <PageHeader
                    title="Find a local guide"
                    description="Guides whose listing has been approved by a moderator. Ask one to show you around."
                >
                    <Link :href="route('login')" class="btn-primary">
                        Become a guide
                    </Link>
                </PageHeader>

                <GuideFilters
                    :filters="filters"
                    :destinations="destinations"
                    :languages="languages"
                    :specialities="specialities"
                    @apply="apply"
                    @set="set"
                    @reset="reset"
                />

                <div v-if="guides.length === 0">
                    <EmptyState
                        title="No guides match that yet"
                        description="Try a different destination, or clear the filters."
                    />
                </div>

                <div
                    v-else
                    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <GuideCard
                        v-for="guide in guides"
                        :key="guide.id"
                        :guide="guide"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
