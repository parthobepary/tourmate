<script setup>
import { useLocale } from '@/Composables/useLocale';
import { useId } from 'vue';

/**
 * A label, whatever is typed into, and what was wrong with it.
 *
 * The slot is given the id, so the label and the box belong together.
 */
defineProps({
    label: { type: String, required: true },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    optional: { type: Boolean, default: false },
});

const id = useId();
const { t } = useLocale();
</script>

<template>
    <div>
        <label :for="id" class="label mb-1.5">
            {{ t(label) }}
            <span v-if="optional" class="font-normal text-ink-faint">({{ t('optional') }})</span>
        </label>

        <slot :id="id" />

        <p v-if="error" class="mt-1 text-xs font-medium text-danger-600">{{ error }}</p>
        <p v-else-if="hint" class="hint">{{ t(hint) }}</p>
    </div>
</template>
