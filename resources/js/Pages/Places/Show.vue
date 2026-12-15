<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    place: { type: Object, required: true },
    saved: { type: Boolean, default: false },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const saving = ref(false);
const note = ref('');

function save() {
    if (saving.value) {
        return;
    }

    saving.value = true;

    router.post(
        route('places.saved.store'),
        {
            place_id: props.place.id,
            name: props.place.name,
            locality: props.place.locality,
            note: note.value || null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => { saving.value = false; },
        },
    );
}
</script>

<template>
    <Head :title="place.name" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                :title="place.name"
                :description="place.address || place.locality || null"
                width="max-w-3xl"
            >
                <a
                    :href="route('places.index')"
                    class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                >
                    Back to the search
                </a>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl page-gutter space-y-6">
                <div class="rounded-lg border border-line bg-surface-card p-4">
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs">
                        <span
                            v-if="place.is_verified"
                            class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 font-medium text-success-700"
                        >
                            Position confirmed
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 rounded-full bg-surface-sunken px-2 py-0.5 font-medium text-ink-muted"
                        >
                            Written by a traveller — no position
                        </span>

                        <span v-if="place.category" class="text-ink-muted">{{ place.category }}</span>

                        <a
                            v-if="place.source_url"
                            :href="place.source_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-ink-muted hover:underline"
                        >
                            Source
                        </a>

                        <span v-if="place.provider" class="text-ink-faint">
                            From {{ place.provider }}
                        </span>
                    </p>

                    <!-- The coordinates, when there are any. -->
                    <p
                        v-if="place.latitude !== null && place.longitude !== null"
                        class="mt-3 text-xs text-ink-muted"
                    >
                        {{ Number(place.latitude).toFixed(5) }},
                        {{ Number(place.longitude).toFixed(5) }}
                    </p>

                    <div class="mt-4 border-t border-line pt-4">
                        <label for="note" class="block text-xs font-medium text-ink-muted">
                            Why are you saving it? (optional)
                        </label>
                        <input
                            id="note"
                            v-model="note"
                            type="text"
                            placeholder="For the day we go to the old town"
                            class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                        >
                        <button
                            type="button"
                            class="mt-2 inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                            :disabled="saving"
                            @click="save"
                        >
                            {{ saving ? 'Saving…' : (saved ? 'Save again' : 'Save to my places') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav />

        <div class="page-body">
            <div class="mx-auto max-w-3xl page-gutter">
                <PageHeader
                    :title="place.name"
                    :description="place.address || place.locality || null"
                >
                    <a
                        :href="route('places.index')"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                    >
                        Back to the search
                    </a>
                </PageHeader>

                <div class="mt-6 space-y-6">
                    <div class="rounded-lg border border-line bg-surface-card p-4">
                        <p class="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs">
                            <span
                                v-if="place.is_verified"
                                class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 font-medium text-success-700"
                            >
                                Position confirmed
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-surface-sunken px-2 py-0.5 font-medium text-ink-muted"
                            >
                                Written by a traveller — no position
                            </span>

                            <span v-if="place.category" class="text-ink-muted">{{ place.category }}</span>

                            <a
                                v-if="place.source_url"
                                :href="place.source_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-ink-muted hover:underline"
                            >
                                Source
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
