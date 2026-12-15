<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import BusBody from '@/Pages/BusServices/Partials/BusBody.vue';
import { classLabels } from '@/Composables/busStatus';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    services: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
    terminals: { type: Array, default: () => [] },
    // Whether the app has an API key for the model. Without one the panel
    // is hidden rather than broken.
    aiEnabled: { type: Boolean, default: false },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

// The form's own copy of the filters, so the fields can be edited before
// the search is run.
const query = reactive({
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    date: props.filters.date ?? '',
    class: props.filters.class ?? '',
});

const classOptions = [
    { value: '', label: 'Any class' },
    ...Object.entries(classLabels).map(([value, label]) => ({ value, label })),
];

function apply() {
    router.get(
        route('buses.index'),
        {
            from: query.from || null,
            to: query.to || null,
            date: query.date || null,
            class: query.class || null,
        },
        { preserveScroll: true, preserveState: true },
    );
}

function reset() {
    query.from = '';
    query.to = '';
    query.date = '';
    query.class = '';

    apply();
}

// Saving a service to the traveller's own panel.
const saving = ref(false);

function save(service) {
    if (saving.value || ! isLoggedIn.value) {
        return;
    }

    saving.value = true;

    router.post(
        route('buses.bookings.store', service.id),
        { travel_date: query.date || null },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => { saving.value = false; },
        },
    );
}

// The AI panel's results. The page loads the plain search; the model is
// asked separately, so a page refresh does not spend a call.
const ai = ref(null);
const aiLoading = ref(false);

const canSuggest = computed(() => props.services.length > 0 && isLoggedIn.value && props.aiEnabled);

/**
 * Ask one of the bus endpoints for a JSON answer.
 *
 * Both the ranker and the live check are plain POSTs that answer with
 * JSON, so they share the request. A failure is not worth shouting
 * about — the plain catalogue results are still on the page.
 *
 * @param {string} url
 * @returns {Promise<object|null>}
 */
async function postForJson(url) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(props.filters),
        });

        return response.ok ? await response.json() : null;
    } catch {
        return null;
    }
}

async function suggest() {
    if (aiLoading.value || ! canSuggest.value) {
        return;
    }

    aiLoading.value = true;

    try {
        ai.value = await postForJson(route('buses.suggest'));
    } finally {
        aiLoading.value = false;
    }
}

// The live web check. It is opt-in and never mixed with the catalogue
// results.
const live = ref(null);
const liveLoading = ref(false);
const liveChecked = ref(false);

async function liveCheck() {
    if (liveLoading.value || ! props.aiEnabled) {
        return;
    }

    liveLoading.value = true;

    try {
        live.value = await postForJson(route('buses.live-check'));
        liveChecked.value = true;
    } finally {
        liveLoading.value = false;
    }
}

// The services, in the order the AI ranked them when it has an opinion.
//
// The server returns the complete order — the ones it ranked first, then
// everything else behind them — so the list only has to be looked up.
const ordered = computed(() => {
    if (! ai.value?.ranked_ids?.length) {
        return props.services;
    }

    const byId = new Map(props.services.map((service) => [service.id, service]));

    return ai.value.ranked_ids
        .map((id) => byId.get(id))
        .filter(Boolean);
});
</script>

<template>
    <Head title="Bus services" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Bus services"
                description="Intercity services between the cities the trips run on, with a link to each operator's own booking site."
                width="max-w-5xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl page-gutter">
                <BusBody
                    :query="query"
                    :terminals="terminals"
                    :class-options="classOptions"
                    :services="ordered"
                    :can-save="isLoggedIn"
                    :ai-enabled="aiEnabled"
                    :ai-loading="aiLoading"
                    :ai="ai"
                    :live="live"
                    :live-loading="liveLoading"
                    :live-checked="liveChecked"
                    @apply="apply"
                    @reset="reset"
                    @save="save"
                    @suggest="suggest"
                    @live-check="liveCheck"
                />
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-5xl page-gutter">
                <PageHeader
                    title="Bus services"
                    description="Intercity services between the cities the trips run on, with a link to each operator's own booking site."
                />

                <div class="mt-6">
                    <BusBody
                        :query="query"
                        :terminals="terminals"
                        :class-options="classOptions"
                        :services="ordered"
                        :can-save="false"
                        :ai-enabled="false"
                        :ai="ai"
                        @apply="apply"
                        @reset="reset"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
