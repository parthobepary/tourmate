<script setup>
import AppIcon from '@/Components/AppIcon.vue';

/**
 * Five stars: to read, or to press when `editable` is on.
 */
const model = defineModel({ type: Number, default: 0 });

defineProps({
    editable: { type: Boolean, default: false },
});
</script>

<template>
    <div v-if="editable" class="flex" role="radiogroup" aria-label="Rating">
        <button
            v-for="star in 5"
            :key="star"
            type="button"
            role="radio"
            class="flex size-10 items-center justify-center rounded-lg"
            :class="star <= model ? 'text-amber-500' : 'text-line-strong hover:text-amber-400'"
            :aria-checked="star === model"
            :aria-label="String(star)"
            @click="model = star"
        >
            <AppIcon name="star" solid />
        </button>
    </div>

    <div v-else class="flex gap-0.5" role="img" :aria-label="`${model} / 5`">
        <AppIcon
            v-for="star in 5"
            :key="star"
            name="star"
            solid
            class="!size-4"
            :class="star <= Math.round(model) ? 'text-amber-500' : 'text-line-strong'"
        />
    </div>
</template>
