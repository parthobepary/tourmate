<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import BlogCard from '@/Components/BlogCard.vue';
import PlaceCover from '@/Components/PlaceCover.vue';
import PromoBanner from '@/Components/PromoBanner.vue';
import RichText from '@/Components/RichText.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link } from '@inertiajs/vue3';

defineProps({
    post: { type: Object, required: true },
    more: { type: Array, default: () => [] },
    ad: { type: Object, default: null },
});

const { t, date } = useLocale();
</script>

<template>
    <SiteLayout :title="post.title" hide-heading>
        <article class="card overflow-hidden">
            <div class="aspect-[1200/500] bg-surface-sunken">
                <PlaceCover :url="post.cover_url" :alt="post.title" category="hill" eager />
            </div>

            <div class="mx-auto max-w-[44rem] px-4 py-7 sm:px-6 sm:py-10">
                <Link :href="route('blog.index')" class="link-brand text-sm">{{ t('Blog') }}</Link>

                <h1 class="mt-2 text-balance text-2xl font-bold leading-tight text-ink sm:text-4xl">{{ post.title }}</h1>

                <p class="mt-3 text-sm text-ink-muted">
                    <template v-if="post.published_at">{{ date(post.published_at) }}</template>
                    <template v-else>{{ t('Draft') }}</template>
                    <template v-if="post.author">, {{ post.author }}</template>
                </p>

                <RichText class="mt-7 sm:text-[17px]" :text="post.body" />
            </div>
        </article>

        <PromoBanner class="mt-5" :promo="ad" />

        <section v-if="more.length" class="mt-10">
            <h2 class="text-lg font-bold text-ink">{{ t('Read next') }}</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <BlogCard v-for="other in more" :key="other.id" :post="other" />
            </div>
        </section>
    </SiteLayout>
</template>
