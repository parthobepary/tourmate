<script setup>
/**
 * A labelled count — the seats left, the tasks still to do.
 */
defineProps({
    label: { type: String, required: true },
    value: { type: [Number, String], required: true },
    // Whether the count deserves attention.
    highlight: { type: Boolean, default: false },
});
</script>

<template>
    <span
        class="pill"
        :class="highlight ? 'bg-brand-50 text-brand-700 ring-brand-100' : 'bg-surface-sunken text-ink-muted ring-line'"
    >
        <span class="font-semibold">{{ value }}</span>
        <span>{{ label }}</span>
    </span>
</template>
