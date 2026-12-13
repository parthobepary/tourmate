<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
        ? 'block w-full border-l-4 border-brand-600 bg-brand-50 ps-3 pe-4 py-3 text-start text-base font-semibold text-brand-800 transition-colors'
        : 'block w-full border-l-4 border-transparent ps-3 pe-4 py-3 text-start text-base font-medium text-ink-muted transition-colors hover:border-line-strong hover:bg-surface-sunken hover:text-ink',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
