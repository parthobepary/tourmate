<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import EmptyState from '@/Components/EmptyState.vue';
import WeatherBody from '@/Pages/Weather/Partials/WeatherBody.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

/**
 * The forecast for a destination.
 *
 * **Nothing on this page was generated.** Every number came from a
 * provider's own answer, and the page says who said it and when it was
 * checked. A forecast that has gone stale says so.
 */
const props = defineProps({
    destination: { type: String, default: '' },
    date: { type: String, default: '' },
    // Sent after the page, so it is not there at first.
    forecasts: { type: Array, default: null },
    limitations: { type: Object, default: () => ({}) },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const form = reactive({
    destination: props.destination,
    date: props.date,
});

const loading = ref(false);

function search() {
    if (loading.value) {
        return;
    }

    loading.value = true;

    router.get(
        route('weather.show'),
        { destination: form.destination || null, date: form.date || null },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => { loading.value = false; },
        },
    );
}

/**
 * The icon for a condition.
 *
 * The condition comes from a provider as free text, so this matches on
 * the words it recognises and falls back to a neutral mark for the
 * ones it does not. It never guesses at a condition the provider did
 * not give.
 *
 * @param {string|null} condition
 * @returns {string}
 */
function iconFor(condition) {
    const text = (condition ?? '').toLowerCase();

    if (text.includes('rain') || text.includes('shower') || text.includes('drizzle')) {
        return '🌧';
    }

    if (text.includes('snow')) {
        return '🌨';
    }

    if (text.includes('storm') || text.includes('thunder')) {
        return '⛈';
    }

    if (text.includes('cloud') || text.includes('overcast')) {
        return '☁️';
    }

    if (text.includes('clear') || text.includes('sunny')) {
        return '☀️';
    }

    if (text.includes('wind')) {
        return '💨';
    }

    return '🌡';
}
</script>

<template>
    <Head title="Weather" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Weather"
                description="The forecast for where you are going, with the source and the time it was checked."
                width="max-w-3xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl page-gutter space-y-6">
                <WeatherBody
                    :form="form"
                    :forecasts="forecasts"
                    :limitations="limitations"
                    :loading="loading"
                    :icon-for="iconFor"
                    @search="search"
                />
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav />

        <div class="page-body">
            <div class="mx-auto max-w-3xl page-gutter">
                <PageHeader
                    title="Weather"
                    description="The forecast for where you are going, with the source and the time it was checked."
                />

                <div class="mt-6 space-y-6">
                    <WeatherBody
                        :form="form"
                        :forecasts="forecasts"
                        :limitations="limitations"
                        :loading="loading"
                        :icon-for="iconFor"
                        @search="search"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
