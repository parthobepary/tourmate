<script setup>
import { computed } from 'vue';

/**
 * The offline copy's state, said plainly.
 *
 * A traveller with no signal needs to know whether the plan in front of
 * them is today's plan or last week's. The indicator says three things:
 * whether the device has a copy, when it was made, and whether it has
 * gone stale.
 *
 * **A stale copy is still shown.** A plan from yesterday beats no plan
 * at all — but it is labelled, so nobody acts on it believing it is
 * current.
 */
const props = defineProps({
    isOffline: { type: Boolean, default: false },
    isStale: { type: Boolean, default: false },
    isBehind: { type: Boolean, default: false },
    hasBundle: { type: Boolean, default: false },
    syncedAt: { type: String, default: null },
    isSyncing: { type: Boolean, default: false },
    freshHours: { type: Number, default: 72 },
});

const emit = defineEmits(['sync', 'clear']);

/**
 * When the copy was made, in words a person can read.
 */
const syncedLabel = computed(() => {
    if (! props.syncedAt) {
        return null;
    }

    const then = new Date(props.syncedAt);
    const minutes = Math.round((Date.now() - then.getTime()) / 60000);

    if (minutes < 1) {
        return 'just now';
    }

    if (minutes < 60) {
        return `${minutes} minutes ago`;
    }

    const hours = Math.round(minutes / 60);

    if (hours < 24) {
        return `${hours} ${hours === 1 ? 'hour' : 'hours'} ago`;
    }

    const days = Math.round(hours / 24);

    return `${days} ${days === 1 ? 'day' : 'days'} ago`;
});
</script>

<template>
    <div
        class="rounded-card border p-4"
        :class="{
            'border-line bg-surface-card': ! isOffline && ! isStale,
            'border-amber-200 bg-amber-50': isOffline || isStale,
        }"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-ink">
                    <template v-if="isOffline">
                        You are offline
                    </template>

                    <template v-else-if="isStale">
                        The offline copy is out of date
                    </template>

                    <template v-else-if="isBehind">
                        The plan has changed since your copy
                    </template>

                    <template v-else-if="hasBundle">
                        The offline copy is ready
                    </template>

                    <template v-else>
                        No offline copy yet
                    </template>
                </p>

                <p class="mt-1 text-xs text-ink-muted">
                    <template v-if="! hasBundle">
                        Save the trip's plan to your phone so you can read
                        it with no signal.
                    </template>

                    <template v-else-if="isStale">
                        Made {{ syncedLabel }}. It is kept for
                        {{ freshHours }} hours and then it goes out of
                        date — the plan shown may have changed.
                    </template>

                    <template v-else-if="isBehind">
                        Made {{ syncedLabel }}. Somebody has changed the
                        plan since then, so check it when you have a
                        signal.
                    </template>

                    <template v-else>
                        Made {{ syncedLabel }}. It stays fresh for
                        {{ freshHours }} hours.
                    </template>
                </p>

                <!--
                    The offline copy never holds an identity document, so
                    the page says so rather than leaving it to be
                    assumed.
                -->
                <p class="mt-2 text-xs text-ink-faint">
                    The offline copy holds your plan — the itinerary,
                    the places, the checklist. Passports and identity
                    documents are never saved to a device.
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    class="btn-secondary"
                    :disabled="isSyncing"
                    @click="emit('sync')"
                >
                    <template v-if="isSyncing">
                        Saving…
                    </template>

                    <template v-else-if="hasBundle">
                        Refresh
                    </template>

                    <template v-else>
                        Save for offline
                    </template>
                </button>

                <button
                    v-if="hasBundle"
                    type="button"
                    class="btn-ghost"
                    @click="emit('clear')"
                >
                    Clear
                </button>
            </div>
        </div>
    </div>
</template>
