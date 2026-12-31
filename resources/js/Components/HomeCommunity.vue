<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import BlogCard from '@/Components/BlogCard.vue';
import DestinationCard from '@/Components/DestinationCard.vue';
import PlaceCover from '@/Components/PlaceCover.vue';
import PromoBanner from '@/Components/PromoBanner.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link } from '@inertiajs/vue3';

/**
 * The part of the home page under the trips: the places people wrote
 * about, the blog, and how to add a place. A part with nothing in it
 * is left out.
 */
defineProps({
    featured: { type: Array, default: () => [] },
    popular: { type: Array, default: () => [] },
    blogPosts: { type: Array, default: () => [] },
    promo: { type: Object, default: null },
});

const { t, number, districtName } = useLocale();

const steps = [
    { icon: 'search', title: 'Look for the place', text: 'Search by name or district. If it is not here yet, add it yourself. You do not need an account.' },
    { icon: 'photo', title: 'Write what you know', text: 'How to get there, what it costs, where to eat. You can add to a page somebody else started, too.' },
    { icon: 'shield', title: 'We check it', text: 'A moderator reads every page and every addition before anybody else sees it.' },
];
</script>

<template>
    <section v-if="featured.length" class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-2xl font-bold text-ink">{{ t('Best destinations') }}</h2>

            <Link :href="route('destinations.index')" class="link-brand py-2 text-sm">{{ t('See all places') }}</Link>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <DestinationCard v-for="destination in featured" :key="destination.id" :destination="destination" />
        </div>
    </section>

    <div v-if="promo" class="mx-auto max-w-4xl px-4 pb-4 sm:px-6">
        <PromoBanner :promo="promo" />
    </div>

    <section v-if="popular.length" class="border-y border-line bg-surface-card">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold text-ink">{{ t('Most visited places') }}</h2>

            <ol class="mt-6 grid gap-x-8 gap-y-2 md:grid-cols-2">
                <li v-for="(destination, index) in popular" :key="destination.id">
                    <Link
                        :href="route('destinations.show', destination.slug)"
                        class="flex items-center gap-4 rounded-lg p-2 transition-colors hover:bg-surface-sunken"
                    >
                        <span class="w-6 shrink-0 text-center text-xl font-bold text-brand-600">{{ number(index + 1) }}</span>

                        <span class="block h-14 w-20 shrink-0 overflow-hidden rounded-lg">
                            <PlaceCover :url="destination.cover_url" :alt="destination.name" :category="destination.category" />
                        </span>

                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-ink">{{ destination.name }}</span>
                            <span class="block text-sm text-ink-muted">
                                {{ districtName(destination) }}, {{ number(destination.views) }} {{ t('views') }}
                            </span>
                        </span>
                    </Link>
                </li>
            </ol>
        </div>
    </section>

    <section v-if="blogPosts.length" class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-2xl font-bold text-ink">{{ t('From the blog') }}</h2>

            <Link :href="route('blog.index')" class="link-brand py-2 text-sm">{{ t('See all posts') }}</Link>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <BlogCard v-for="post in blogPosts" :key="post.id" :post="post" />
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold text-ink">{{ t('How a place gets here') }}</h2>

        <ol class="mt-6 grid gap-8 md:grid-cols-3">
            <li v-for="step in steps" :key="step.title">
                <span class="flex size-11 items-center justify-center rounded-full bg-brand-600 text-white">
                    <AppIcon :name="step.icon" class="!size-5" />
                </span>

                <h3 class="mt-4 text-lg font-semibold text-ink">{{ t(step.title) }}</h3>
                <p class="mt-1 text-[15px] leading-relaxed text-ink-muted">{{ t(step.text) }}</p>
            </li>
        </ol>

        <div class="mt-12 flex flex-wrap items-center justify-between gap-5 rounded-2xl bg-brand-800 px-6 py-8 text-white sm:px-10">
            <div class="max-w-xl">
                <h2 class="text-2xl font-bold">{{ t('Is your area missing?') }}</h2>
                <p class="mt-1 text-brand-100">{{ t('Nobody knows it better than you. Write the page the next traveller needs.') }}</p>
            </div>

            <Link :href="route('destinations.create')" class="btn bg-white text-brand-800 hover:bg-brand-50">
                {{ t('Add a place') }}
            </Link>
        </div>
    </section>
</template>
