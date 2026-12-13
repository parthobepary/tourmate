<script setup>
defineProps({
    coverUrl: {
        type: String,
        default: null,
    },
    alt: {
        type: String,
        default: '',
    },
    // Shown in place of the photo when a trip has no cover yet.
    placeholder: {
        type: String,
        default: '',
    },
    // The card's placeholder is smaller than the detail page's.
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div
        v-if="coverUrl"
        class="aspect-[3/2] w-full overflow-hidden bg-surface-sunken"
    >
        <img
            :src="coverUrl"
            :alt="alt"
            class="h-full w-full object-cover"
        />
    </div>

    <div
        v-else
        class="flex aspect-[3/2] w-full items-center justify-center bg-gradient-to-br from-brand-100 via-brand-50 to-surface-sunken"
    >
        <span
            :class="compact ? 'text-2xl' : 'text-4xl'"
            class="font-semibold text-brand-400"
        >
            {{ placeholder }}
        </span>
    </div>
</template>
