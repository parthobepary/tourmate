<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Link
        :href="href"
        class="block w-full px-4 py-2.5 text-start text-sm leading-5 text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus:bg-surface-sunken focus:text-ink focus:outline-none"
    >
        <slot />
    </Link>
</template>
