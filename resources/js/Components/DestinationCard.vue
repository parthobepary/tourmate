<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import PlaceCover from '@/Components/PlaceCover.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link } from '@inertiajs/vue3';

defineProps({
    destination: { type: Object, required: true },
});

const { t, number, districtName } = useLocale();
</script>

<template>
    <Link
        :href="route('destinations.show', destination.slug)"
        class="card group flex flex-col overflow-hidden transition-shadow hover:shadow-raised"
    >
        <div class="relative aspect-[3/2] overflow-hidden bg-surface-sunken">
            <PlaceCover
                :url="destination.cover_url"
                :alt="destination.name"
                :category="destination.category"
                class="transition-transform duration-500 group-hover:scale-105"
            />

            <span class="absolute left-3 top-3 rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-ink">
                {{ districtName(destination) }}
            </span>
        </div>

        <div class="flex flex-1 flex-col p-4">
            <h3 class="line-clamp-2 text-base font-semibold leading-snug text-ink group-hover:text-brand-700">
                {{ destination.name }}
            </h3>

            <p class="mt-1.5 line-clamp-2 text-sm text-ink-muted">{{ destination.excerpt }}</p>

            <div class="mt-auto flex items-center gap-3 pt-3 text-xs text-ink-muted">
                <span>{{ t(destination.category_label) }}</span>

                <span v-if="destination.rating" class="inline-flex items-center gap-1">
                    <AppIcon name="star" solid class="!size-3.5 text-amber-500" />
                    {{ number(destination.rating) }}
                    ({{ number(destination.reviews_count) }})
                </span>

                <span class="ml-auto">{{ number(destination.views) }} {{ t('views') }}</span>
            </div>
        </div>
    </Link>
</template>
