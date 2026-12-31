<script setup>
import { useLocale } from '@/Composables/useLocale';

/**
 * A banner somebody paid for. It always says so.
 */
defineProps({
    promo: { type: Object, default: null },
});

const { t } = useLocale();
</script>

<template>
    <a
        v-if="promo"
        :href="promo.link"
        target="_blank"
        rel="nofollow sponsored noopener"
        class="card relative block overflow-hidden"
    >
        <img :src="promo.image_url" :alt="promo.title" class="aspect-[3/1] w-full object-cover" loading="lazy">

        <span class="absolute right-2 top-2 rounded bg-black/65 px-2 py-0.5 text-[11px] font-medium text-white">
            {{ t('Sponsored') }}
        </span>
    </a>
</template>
