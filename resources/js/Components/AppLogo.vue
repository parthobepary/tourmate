<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    // The mark on its own, without the wordmark.
    markOnly: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white">
            <ApplicationLogo class="size-7" />
        </span>

        <span v-if="! markOnly" class="text-2xl font-extrabold tracking-tight text-brand-600">
            TourMate
        </span>
    </span>
</template>
