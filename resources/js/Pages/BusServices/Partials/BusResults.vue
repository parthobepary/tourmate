<script setup>
import BusServiceCard from '@/Pages/BusServices/Partials/BusServiceCard.vue';
import LiveBusResults from '@/Pages/BusServices/Partials/LiveBusResults.vue';

/**
 * The list of services, with the AI's advice above it.
 */
defineProps({
    services: { type: Array, default: () => [] },
    canSave: { type: Boolean, default: false },
    // Whether the model can be asked at all.
    aiEnabled: { type: Boolean, default: false },
    // Whether the model is being asked right now.
    aiLoading: { type: Boolean, default: false },
    // The model's answer, when there is one.
    ai: { type: Object, default: null },
    // The live web check, when it has been run.
    live: { type: Object, default: null },
    // Whether the live check is running right now.
    liveLoading: { type: Boolean, default: false },
    // Whether the live check has been run and found nothing.
    liveChecked: { type: Boolean, default: false },
});

const emit = defineEmits(['save', 'suggest', 'live-check']);
</script>

<template>
    <div class="space-y-4">
        <!-- The AI panel. It ranks the services above; it never adds one of
             its own. -->
        <div
            v-if="aiEnabled"
            class="rounded-card border border-brand-100 bg-brand-50 p-4"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-brand-800">
                        Not sure which one?
                    </p>

                    <p class="mt-1 text-sm leading-relaxed text-brand-900">
                        Ask the assistant to rank these services for your trip.
                        It only re-orders what is already on this page — it
                        never adds a bus or a fare of its own.
                    </p>
                </div>

                <button
                    type="button"
                    class="btn-primary shrink-0 px-3 py-2"
                    :disabled="aiLoading || services.length === 0"
                    @click="emit('suggest')"
                >
                    {{ aiLoading ? 'Thinking…' : 'Rank these' }}
                </button>
            </div>

            <div
                v-if="ai?.explanation"
                class="mt-3 border-t border-brand-100 pt-3"
            >
                <p class="text-sm font-semibold text-brand-800">
                    How to pick
                </p>

                <p class="mt-1 text-sm leading-relaxed text-brand-900">
                    {{ ai.explanation }}
                </p>
            </div>
        </div>

        <div
            v-if="services.length === 0"
            class="empty-state"
        >
            <p class="text-sm font-medium text-ink">
                No services match that search
            </p>

            <p class="text-sm text-ink-muted">
                Try a different city, or clear the search.
            </p>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2">
            <BusServiceCard
                v-for="service in services"
                :key="service.id"
                :service="service"
                :can-save="canSave"
                @save="emit('save', $event)"
            />
        </div>

        <!-- The live check. It is opt-in and always clearly marked. -->
        <div
            v-if="aiEnabled"
            class="rounded-card border border-line bg-surface-card p-4 shadow-card"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink">
                        Check the live web
                    </p>

                    <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                        Search the operators' own sites for this route. The
                        results are not checked against our catalogue, so
                        confirm them with the operator before you travel.
                    </p>
                </div>

                <button
                    type="button"
                    class="btn-secondary shrink-0 px-3 py-2"
                    :disabled="liveLoading"
                    @click="emit('live-check')"
                >
                    {{ liveLoading ? 'Searching…' : 'Check live' }}
                </button>
            </div>

            <LiveBusResults
                v-if="liveChecked"
                :live="live"
                :loading="liveLoading"
            />
        </div>
    </div>
</template>
