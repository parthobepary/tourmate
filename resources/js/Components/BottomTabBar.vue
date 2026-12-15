<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';

/**
 * The row of icons at the bottom of a phone.
 *
 * This is a flex sibling of the page's `<main>`, never a fixed overlay.
 * A fixed bar would sit on top of the chat composer, because the
 * composer is inside the scrollable area rather than over it.
 *
 * Five slots and no words under them, the way a phone's own apps do it:
 * home, trips, a raised button in the middle, notifications and the
 * person. A word under every icon takes the room the icon needs and the
 * row stops reading as a row of buttons. The rest of the sections are
 * one tap away in the menu at the top.
 */
const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);

const tabs = computed(() => [
    {
        key: 'home',
        label: 'Home',
        href: route('dashboard'),
        active: route().current('dashboard'),
        icon: 'M3 10.5L12 3l9 7.5M5.25 9.75V20.25a.75.75 0 00.75.75h3.5v-6h5.25v6h3.5a.75.75 0 00.75-.75V9.75',
    },
    {
        key: 'trips',
        label: 'Trips',
        href: route('tours.index'),
        active: route().current(
            'tours.index',
            'tours.show',
            'tours.create',
            'tours.edit',
        ),
        icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
    },
    // The middle slot is the button that makes something, so it is not a
    // tab at all — it stands up off the row instead of sitting in it.
    {
        key: 'add',
        label: 'Create post',
        href: route('posts.create'),
        isButton: true,
        icon: 'M12 4.5v15m7.5-7.5h-15',
    },
    {
        key: 'notifications',
        label: 'Notifications',
        href: route('notifications.index'),
        active: route().current('notifications.index'),
        icon: 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0',
    },
    {
        key: 'profile',
        label: 'Profile',
        href: route('profile.edit'),
        active: route().current('profile.edit'),
        icon: 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
    },
]);
</script>

<template>
    <nav
        class="bottom-bar pb-[env(safe-area-inset-bottom,0px)] md:hidden"
        aria-label="Main"
    >
        <div class="flex h-bottom-bar items-center">
            <template v-for="tab in tabs" :key="tab.key">
                <!-- The raised button in the middle. -->
                <div v-if="tab.isButton" class="flex flex-1 justify-center">
                    <Link
                        :href="tab.href"
                        class="flex h-12 w-12 -translate-y-4 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg shadow-brand-600/25 ring-4 ring-surface-card transition-transform active:scale-95"
                        :aria-label="tab.label"
                    >
                        <svg
                            class="size-7"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.25"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                :d="tab.icon"
                            />
                        </svg>
                    </Link>
                </div>

                <!-- An ordinary tab. -->
                <Link
                    v-else
                    :href="tab.href"
                    class="flex flex-1 items-center justify-center text-ink-faint transition-colors"
                    :class="tab.active ? 'text-brand-700' : 'hover:text-ink'"
                    :aria-label="tab.label"
                    :aria-current="tab.active ? 'page' : undefined"
                >
                    <svg
                        class="size-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.75"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            :d="tab.icon"
                        />
                    </svg>
                </Link>
            </template>
        </div>
    </nav>
</template>
