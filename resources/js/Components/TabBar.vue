<script setup>
import { computed } from 'vue';

/**
 * A segmented control — the day tabs on a trip's itinerary.
 *
 * The row scrolls sideways on a phone rather than wrapping, so a
 * two-week trip does not push the content off the screen.
 */
const props = defineProps({
    // The tabs. Each one needs a `key` and a `label`.
    tabs: { type: Array, default: () => [] },
    // The key of the tab that is showing.
    modelValue: { type: [String, Number], default: null },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <div
        class="flex gap-1 overflow-x-auto border-b border-line [scrollbar-width:none] sm:flex-wrap sm:overflow-visible"
        role="tablist"
    >
        <button
            v-for="tab in props.tabs"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="tab.key === props.modelValue"
            class="shrink-0 border-b-2 px-3 py-2 text-sm font-medium transition-colors"
            :class="tab.key === props.modelValue
                ? 'border-brand-600 text-brand-700'
                : 'border-transparent text-ink-muted hover:border-line-strong hover:text-ink'"
            @click="emit('update:modelValue', tab.key)"
        >
            <slot name="tab" :tab="tab">
                {{ tab.label }}
            </slot>
        </button>
    </div>
</template>
