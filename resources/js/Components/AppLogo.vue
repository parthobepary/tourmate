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
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
            <ApplicationLogo class="h-6 w-6" />
        </span>

        <span v-if="! markOnly" class="text-lg font-extrabold tracking-tight text-ink">
            Tour<span class="text-brand-700">Mate</span>
        </span>
    </span>
</template>
