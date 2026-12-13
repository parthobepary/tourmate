<script setup>
import Card from '@/Components/Card.vue';

/**
 * What the group will get to see.
 */
defineProps({
    places: { type: Array, default: () => [] },
});
</script>

<template>
    <Card v-if="places.length">
        <h2 class="section-title">Places to see</h2>

        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            <li
                v-for="place in places"
                :key="place.id"
                class="flex items-start gap-3 rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">
                        {{ place.name }}
                    </p>

                    <p
                        v-if="place.note"
                        class="mt-0.5 text-xs text-ink-muted"
                    >
                        {{ place.note }}
                    </p>
                </div>
            </li>
        </ul>
    </Card>
</template>
