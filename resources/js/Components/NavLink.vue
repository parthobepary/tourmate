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
        ? 'inline-flex items-center border-b-2 border-brand-600 px-1 pt-1 text-sm font-semibold leading-5 text-brand-800 transition-colors'
        : 'inline-flex items-center border-b-2 border-transparent px-1 pt-1 text-sm font-medium leading-5 text-ink-muted transition-colors hover:border-line-strong hover:text-ink',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
