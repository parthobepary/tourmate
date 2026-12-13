<script setup>
/**
 * One day of a trip's itinerary.
 */
defineProps({
    day: { type: Object, required: true },
});
</script>

<template>
    <article class="rounded-lg border border-line bg-surface-card p-4">
        <div class="flex items-start gap-3">
            <!-- The day number, as a badge. -->
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">
                {{ day.day_number }}
            </span>

            <div class="min-w-0 flex-1">
                <h3 class="text-sm font-semibold text-ink">
                    {{ day.title }}
                </h3>

                <p
                    v-if="day.place"
                    class="mt-0.5 flex items-center gap-1 text-xs text-ink-muted"
                >
                    <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>

                    {{ day.place }}
                </p>

                <p
                    v-if="day.description"
                    class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-muted"
                >
                    {{ day.description }}
                </p>
            </div>
        </div>
    </article>
</template>
