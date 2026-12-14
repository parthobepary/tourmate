<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * One place in a list.
 *
 * The card says plainly where the place came from. A place a provider
 * confirmed is marked as confirmed and carries its source; a place
 * somebody wrote says so, and has no pin because it has no position.
 */
const props = defineProps({
    place: { type: Object, required: true },
    // Whether the traveller may save it. A guest may read, but the
    // wishlist belongs to somebody.
    canSave: { type: Boolean, default: false },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const saving = ref(false);
const showSave = ref(false);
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
            onSuccess: () => {
                showSave.value = false;
                note.value = '';
            },
            onFinish: () => { saving.value = false; },
        },
    );
}
</script>

<template>
    <article class="rounded-lg border border-line bg-surface-card p-4">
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
                <p v-else-if="place.locality" class="mt-0.5 text-xs text-ink-muted">
                    {{ place.locality }}
                </p>

                <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                    <!-- The provenance. This is the whole point of the
                         card: a place a provider confirmed is not the
                         same thing as a place somebody typed. -->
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

                    <span v-if="place.category" class="text-ink-muted">
                        {{ place.category }}
                    </span>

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
            </div>

            <!-- The save. -->
            <div class="shrink-0">
                <button
                    v-if="canSave"
                    type="button"
                    class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                    @click="showSave = ! showSave"
                >
                    Save
                </button>
                <a
                    v-else
                    :href="route('login')"
                    class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                >
                    Sign in to save
                </a>
            </div>
        </div>

        <!-- The note, and the save itself. -->
        <div v-if="showSave" class="mt-3 border-t border-line pt-3">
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
                {{ saving ? 'Saving…' : 'Save to my places' }}
            </button>
        </div>
    </article>
</template>
