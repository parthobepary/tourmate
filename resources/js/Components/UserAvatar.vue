<script setup>
import { computed } from 'vue';

const props = defineProps({
    url: { type: String, default: null },
    initials: { type: String, default: '?' },
    name: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm | md | lg | xl
});

const sizeClasses = {
    sm: 'h-8 w-8 text-xs',
    md: 'h-10 w-10 text-sm',
    lg: 'h-16 w-16 text-lg',
    xl: 'h-28 w-28 text-3xl',
    // A row in the inbox. It sits between the medium and the large, so
    // the name beside it still has the room to breathe.
    inbox: 'h-12 w-12 text-sm',
};

const classes = computed(() => sizeClasses[props.size] ?? sizeClasses.md);
</script>

<template>
    <span
        :class="[
            classes,
            'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-50 font-semibold uppercase tracking-wide text-brand-700 ring-1 ring-inset ring-brand-100',
        ]"
    >
        <img
            v-if="url"
            :src="url"
            :alt="name ? `${name}'s avatar` : 'Avatar'"
            class="h-full w-full object-cover"
        />
        <span v-else aria-hidden="true">{{ initials }}</span>
        <span v-if="!url && name" class="sr-only">{{ name }}</span>
    </span>
</template>
