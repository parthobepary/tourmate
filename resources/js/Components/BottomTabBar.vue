<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

/**
 * The row of icons at the bottom of a phone.
 *
 * This is a flex sibling of the page's `<main>`, never a fixed overlay.
 * A fixed bar would sit on top of the chat composer, because the
 * composer is inside the scrollable area rather than over it.
 */
const tabs = computed(() => [
    {
        label: 'Trips',
        href: route('tours.index'),
        active: route().current('tours.index', 'tours.show', 'tours.create', 'tours.edit'),
        icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
    },
    {
        label: 'Feed',
        href: route('posts.index'),
        active: route().current('posts.index', 'posts.show', 'posts.create', 'posts.edit'),
        icon: 'M4 5h16M4 12h16M4 19h10',
    },
    {
        label: 'Chat',
        href: route('chat.index'),
        active: route().current('chat.index', 'chat.show'),
        icon: 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
    },
    {
        label: 'Buses',
        href: route('buses.index'),
        active: route().current('buses.index'),
        icon: 'M8 19v-6a2 2 0 012-2h4a2 2 0 012 2v6M5 19h14a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2zm1-7h12M7 15h.01M17 15h.01',
    },
    {
        label: 'Stay',
        href: route('accommodations.index'),
        active: route().current('accommodations.index', 'accommodations.show'),
        icon: 'M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6',
    },
    {
        label: 'Guides',
        href: route('guides.index'),
        active: route().current('guides.index', 'guides.show'),
        icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    },
    {
        label: 'Panel',
        href: route('dashboard'),
        active: route().current('dashboard'),
        icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
    },
]);
</script>

<template>
    <nav
        class="bottom-bar pb-[env(safe-area-inset-bottom,0px)] md:hidden"
        aria-label="Main"
    >
        <div class="flex h-bottom-bar items-stretch">
            <Link
                v-for="tab in tabs"
                :key="tab.label"
                :href="tab.href"
                class="flex flex-1 flex-col items-center justify-center gap-0.5 text-ink-faint transition-colors"
                :class="tab.active ? 'text-brand-700' : 'hover:text-ink'"
                :aria-current="tab.active ? 'page' : undefined"
            >
                <svg
                    class="size-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        :d="tab.icon"
                    />
                </svg>

                <span class="text-[10px] font-medium leading-none">
                    {{ tab.label }}
                </span>
            </Link>
        </div>
    </nav>
</template>
