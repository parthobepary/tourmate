<script setup>
import Card from '@/Components/Card.vue';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * What the group will get to see.
 *
 * A place with a confirmed position is marked, and a place without one
 * says so — the trip page never pretends a place is pinned when it is
 * not.
 */
const props = defineProps({
    places: { type: Array, default: () => [] },
    // Only a planner may add a place to the trip's list.
    canEdit: { type: Boolean, default: false },
    // The trip's slug, for the routes.
    tourSlug: { type: String, default: '' },
});

const adding = ref(false);
const name = ref('');
const note = ref('');
const saving = ref(false);

function startAdding() {
    adding.value = true;
    name.value = '';
    note.value = '';
}

function cancel() {
    adding.value = false;
    name.value = '';
    note.value = '';
}

function save() {
    if (saving.value || name.value.trim() === '') {
        return;
    }

    saving.value = true;

    router.post(
        route('tours.places.store', props.tourSlug),
        { name: name.value.trim(), note: note.value.trim() || null },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                adding.value = false;
                name.value = '';
                note.value = '';
            },
            onFinish: () => { saving.value = false; },
        },
    );
}
</script>

<template>
    <Card v-if="places.length || canEdit">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="section-title">Places to see</h2>

            <button
                v-if="canEdit && ! adding"
                type="button"
                class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                @click="startAdding"
            >
                Add a place
            </button>
        </div>

        <ul v-if="places.length" class="mt-4 grid gap-3 sm:grid-cols-2">
            <li
                v-for="place in places"
                :key="place.id"
                class="flex items-start gap-3 rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">
                        {{ place.name }}
                    </p>

                    <p
                        v-if="place.note"
                        class="mt-0.5 text-xs text-ink-muted"
                    >
                        {{ place.note }}
                    </p>

                    <!-- The position, or the lack of one. -->
                    <p v-if="place.is_verified" class="mt-1 text-[11px] font-medium text-success-700">
                        Position confirmed
                    </p>
                    <p v-else-if="! place.has_position" class="mt-1 text-[11px] text-ink-faint">
                        No position yet
                    </p>
                </div>
            </li>
        </ul>

        <!-- The add form. -->
        <div v-if="adding" class="mt-4 border-t border-line pt-4">
            <label for="place-name" class="block text-sm font-medium text-ink">
                The place
            </label>
            <input
                id="place-name"
                v-model="name"
                type="text"
                placeholder="Where are you going?"
                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
            >

            <label for="place-note" class="mt-3 block text-sm font-medium text-ink">
                A note (optional)
            </label>
            <input
                id="place-note"
                v-model="note"
                type="text"
                placeholder="Why the group should go"
                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
            >

            <p class="mt-2 text-xs text-ink-muted">
                We will look for where it is. If we cannot confirm a position, the place
                stays on the list without one rather than being put in the wrong place.
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    type="button"
                    class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                    :disabled="saving || name.trim() === ''"
                    @click="save"
                >
                    {{ saving ? 'Saving…' : 'Add to the trip' }}
                </button>
                <button
                    type="button"
                    class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-sunken"
                    @click="cancel"
                >
                    Cancel
                </button>
            </div>
        </div>
    </Card>
</template>
