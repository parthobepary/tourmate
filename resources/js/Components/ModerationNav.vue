<script setup>
import { Link } from '@inertiajs/vue3';

/**
 * The moderator's sections, as a row of links at the top of every
 * moderation page, so each queue can be reached without typing a URL.
 */
const sections = [
    { label: 'Post reports', route: 'moderation.reports' },
    { label: 'Guides', route: 'moderation.guides.index' },
    { label: 'Guide reports', route: 'moderation.guide-reports.index' },
    { label: 'Guide reviews', route: 'moderation.guide-reviews.index' },
    { label: 'Stays', route: 'moderation.accommodations.index' },
    { label: 'Stay reports', route: 'moderation.accommodation-reports.index' },
    { label: 'Destinations', route: 'moderation.destinations.index' },
    { label: 'Blog', route: 'moderation.blog.index' },
    { label: 'Shop', route: 'moderation.shop.index' },
    { label: 'Wallet and ads', route: 'moderation.wallet.index' },
    { label: 'Messages', route: 'moderation.messages.index' },
];
</script>

<template>
    <nav
        class="flex gap-1 overflow-x-auto border-b border-line [scrollbar-width:none] sm:flex-wrap sm:overflow-visible"
        aria-label="Moderation"
    >
        <Link
            v-for="section in sections"
            :key="section.route"
            :href="route(section.route)"
            class="shrink-0 border-b-2 px-3 py-2 text-sm font-medium transition-colors"
            :class="route().current(section.route)
                ? 'border-brand-600 text-brand-700'
                : 'border-transparent text-ink-muted hover:border-line-strong hover:text-ink'"
            :aria-current="route().current(section.route) ? 'page' : undefined"
        >
            {{ section.label }}
        </Link>
    </nav>
</template>
