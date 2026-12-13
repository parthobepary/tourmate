<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <div class="empty-state">
        <div
            v-if="$slots.icon"
            class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-50 text-brand-700"
        >
            <slot name="icon" />
        </div>

        <p class="text-sm font-semibold text-ink">{{ title }}</p>

        <p v-if="description" class="max-w-sm text-sm text-ink-muted">
            {{ description }}
        </p>

        <div v-if="$slots.default" class="mt-2">
            <slot />
        </div>
    </div>
</template>
