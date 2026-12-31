<script setup>
import PlaceCover from '@/Components/PlaceCover.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link } from '@inertiajs/vue3';

defineProps({
    post: { type: Object, required: true },
});

const { date } = useLocale();
</script>

<template>
    <Link
        :href="route('blog.show', post.slug)"
        class="card group flex flex-col overflow-hidden transition-shadow hover:shadow-raised"
    >
        <div class="aspect-[1200/630] overflow-hidden bg-surface-sunken">
            <PlaceCover
                :url="post.cover_url"
                :alt="post.title"
                category="hill"
                class="transition-transform duration-500 group-hover:scale-105"
            />
        </div>

        <div class="p-4">
            <time v-if="post.published_at" :datetime="post.published_at" class="text-xs text-ink-muted">
                {{ date(post.published_at) }}
            </time>

            <h3 class="mt-1 line-clamp-2 text-base font-semibold leading-snug text-ink group-hover:text-brand-700">
                {{ post.title }}
            </h3>

            <p class="mt-1.5 line-clamp-3 text-sm text-ink-muted">{{ post.excerpt }}</p>
        </div>
    </Link>
</template>
