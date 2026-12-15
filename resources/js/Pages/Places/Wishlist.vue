<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The traveller's own wishlist.
 *
 * It is private — it is on nobody's trip page and nobody else sees it.
 */
const props = defineProps({
    places: { type: Array, default: () => [] },
});

const removing = ref(null);

function remove(place) {
    if (removing.value) {
        return;
    }

    removing.value = place.id;

    // `router.delete` takes the options as its second argument, so
    // they are passed here rather than after a second `{}`.
    router.delete(route('places.saved.destroy', place.id), {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => { removing.value = null; },
    });
}
</script>

<template>
    <Head title="My saved places" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="My saved places"
                description="Places you have kept for later. Only you can see this list."
                width="max-w-3xl"
            >
                <a
                    :href="route('places.index')"
                    class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                >
                    Find a place
                </a>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl page-gutter space-y-4">
                <article
                    v-for="place in places"
                    :key="place.id"
                    class="rounded-lg border border-line bg-surface-card p-4"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-ink">
                                <a
                                    :href="route('places.show', { name: place.name, locality: place.locality })"
                                    class="hover:underline"
                                >
                                    {{ place.name }}
                                </a>
                            </h3>

                            <p v-if="place.address" class="mt-0.5 text-xs text-ink-muted">
                                {{ place.address }}
                            </p>

                            <p v-if="place.note" class="mt-2 text-sm text-ink-muted">
                                {{ place.note }}
                            </p>

                            <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                <span
                                    v-if="place.is_verified"
                                    class="rounded-full bg-success-50 px-2 py-0.5 font-medium text-success-700"
                                >
                                    Position confirmed
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-surface-sunken px-2 py-0.5 font-medium text-ink-muted"
                                >
                                    No position
                                </span>
                                <span v-if="place.category" class="text-ink-muted">{{ place.category }}</span>
                            </p>
                        </div>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] shrink-0 items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink-muted hover:bg-surface-sunken hover:text-danger-600 disabled:opacity-60"
                            :disabled="removing === place.id"
                            @click="remove(place)"
                        >
                            {{ removing === place.id ? 'Removing…' : 'Remove' }}
                        </button>
                    </div>
                </article>

                <EmptyState
                    v-if="places.length === 0"
                    title="No saved places yet"
                    description="Search for a place and save it here, so it is waiting for you when you plan the trip."
                >
                    <a
                        :href="route('places.index')"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700"
                    >
                        Find a place
                    </a>
                </EmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
