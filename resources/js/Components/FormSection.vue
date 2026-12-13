<script setup>
import { computed, ref } from 'vue';

/**
 * A section of the composer that can be opened and closed.
 *
 * The trip composer is one long card rather than a wizard, so each part
 * of the trip — the checklist, the itinerary — folds away until it is
 * wanted. On a phone every section starts closed; on a desktop the first
 * one is open.
 */
const props = defineProps({
    label: { type: String, required: true },
    icon: { type: String, default: '' },
    hint: { type: String, default: '' },
    // How many rows are in the section, shown as a count on the trigger.
    count: { type: Number, default: null },
    // Whether the section is open when the composer first appears.
    open: { type: Boolean, default: false },
});

const emit = defineEmits(['toggle']);

const isOpen = ref(props.open);

// The parent keeps a chip row in step with whichever section is open, so
// it needs to hear when the section opens or closes.
const toggle = () => {
    isOpen.value = ! isOpen.value;

    emit('toggle', isOpen.value);
};

// The chip row opens a section directly, so the section has to answer
// to an outside caller rather than only to its own trigger.
function open() {
    isOpen.value = true;

    emit('toggle', true);
}

defineExpose({ open, isOpen });

const countLabel = computed(() => {
    if (props.count === null) {
        return null;
    }

    return props.count === 1 ? '1 item' : `${props.count} items`;
});
</script>

<template>
    <section class="form-section">
        <button
            type="button"
            class="form-section-trigger"
            :aria-expanded="isOpen"
            @click="toggle"
        >
            <span
                v-if="icon"
                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700"
                aria-hidden="true"
            >
                <slot name="icon" />
            </span>

            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-ink">{{ label }}</span>

                <span v-if="hint" class="block text-xs text-ink-faint">{{ hint }}</span>
            </span>

            <span
                v-if="countLabel"
                class="shrink-0 rounded-full bg-surface-sunken px-2 py-0.5 text-xs font-medium text-ink-muted"
            >
                {{ countLabel }}
            </span>

            <svg
                class="size-4 shrink-0 text-ink-faint transition-transform"
                :class="isOpen ? 'rotate-180' : ''"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div v-show="isOpen" class="border-t border-line p-4">
            <slot />
        </div>
    </section>
</template>
