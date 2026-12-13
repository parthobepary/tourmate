<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    // The smaller variant is used where the button sits next to a heading.
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Link
        :href="route('tours.create')"
        :class="compact
            ? 'btn-primary px-3'
            : 'btn-primary'"
    >
        <slot>Post a trip</slot>
    </Link>
</template>
