<script setup>
import AppIcon from '@/Components/AppIcon.vue';

defineProps({
    product: { type: Object, required: true },
});
</script>

<template>
    <img v-if="product.photo_url" :src="product.photo_url" :alt="product.name" class="aspect-square w-full object-cover" loading="lazy">

    <div v-else class="flex aspect-square w-full items-center justify-center bg-brand-50 text-brand-300" aria-hidden="true">
        <AppIcon name="cart" class="!size-14" />
    </div>
</template>
