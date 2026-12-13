<script setup>
defineProps({
    // Removes the body padding for cards whose content manages its own.
    flush: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div :class="flush ? 'card overflow-hidden' : 'card p-5 sm:p-6'">
        <slot />
    </div>
</template>
