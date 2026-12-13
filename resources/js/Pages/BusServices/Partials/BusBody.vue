<script setup>
import BusResults from '@/Pages/BusServices/Partials/BusResults.vue';
import BusSearchForm from '@/Pages/BusServices/Partials/BusSearchForm.vue';

/**
 * The search form and the results, together.
 *
 * The page shows the same body whether the reader is signed in or a
 * guest, so it lives here rather than being written out twice.
 */
defineProps({
    query: { type: Object, required: true },
    terminals: { type: Array, default: () => [] },
    classOptions: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    // Whether the reader may save a service to their own panel.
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
    // Whether the live check has been run.
    liveChecked: { type: Boolean, default: false },
});

const emit = defineEmits(['apply', 'reset', 'save', 'suggest', 'live-check']);
</script>

<template>
    <div class="space-y-6">
        <BusSearchForm
            :query="query"
            :terminals="terminals"
            :class-options="classOptions"
            @apply="emit('apply')"
            @reset="emit('reset')"
        />

        <BusResults
            :services="services"
            :can-save="canSave"
            :ai-enabled="aiEnabled"
            :ai-loading="aiLoading"
            :ai="ai"
            :live="live"
            :live-loading="liveLoading"
            :live-checked="liveChecked"
            @save="emit('save', $event)"
            @suggest="emit('suggest')"
            @live-check="emit('live-check')"
        />
    </div>
</template>
