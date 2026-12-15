<script setup>
import AppTopBar from '@/Components/AppTopBar.vue';
import BottomTabBar from '@/Components/BottomTabBar.vue';
import AppLogo from '@/Components/AppLogo.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    // The trip pages are wider than the default.
    wide: {
        type: Boolean,
        default: false,
    },
});

const links = [
    { route: 'posts.index', label: 'Feed' },
    { route: 'tours.index', label: 'Trips' },
    { route: 'partners.index', label: 'Travellers' },
    { route: 'guides.index', label: 'Guides' },
    { route: 'accommodations.index', label: 'Stay' },
    { route: 'places.index', label: 'Places' },
    { route: 'buses.index', label: 'Buses' },
];

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
</script>

<template>
    <!-- Somebody who is signed in keeps the app's own bars on a public
         page, so opening a trip does not feel like leaving the app.

         `contents` takes this box out of the layout, so the bar sticks
         to the page rather than to the box. -->
    <div
        v-if="isLoggedIn"
        class="contents"
        data-page-nav="member"
    >
        <AppTopBar />
        <FlashMessage floating />
        <BottomTabBar class="fixed inset-x-0 bottom-0 z-sheet" />
    </div>

    <div
        v-else
        class="contents"
        data-page-nav="guest"
    >
        <nav class="sticky top-0 z-sheet bg-surface-card shadow-bar">
            <div
                :class="wide ? 'max-w-6xl' : 'max-w-4xl'"
                class="mx-auto flex h-14 items-center justify-between gap-3 px-3 sm:px-4 lg:px-6"
            >
                <Link href="/">
                    <AppLogo />
                </Link>

                <div class="flex items-center gap-2 whitespace-nowrap text-[15px]">
                    <Link
                        v-for="link in links"
                        :key="link.route"
                        :href="route(link.route)"
                        class="hidden min-h-[2.5rem] items-center rounded-lg px-3 font-semibold transition-colors lg:inline-flex"
                        :class="route().current(link.route) ? 'bg-brand-50 text-brand-700' : 'text-ink-muted hover:bg-surface-sunken'"
                    >
                        {{ link.label }}
                    </Link>

                    <Link :href="route('login')" class="btn-primary">
                        Log in
                    </Link>

                    <Link :href="route('register')" class="btn-secondary hidden sm:inline-flex">
                        Sign up
                    </Link>
                </div>
            </div>

            <!-- The same links on a smaller screen, in a row that scrolls
                 sideways. -->
            <div class="scroll-hidden flex gap-1 overflow-x-auto px-3 pb-2 lg:hidden">
                <Link
                    v-for="link in links"
                    :key="link.route"
                    :href="route(link.route)"
                    class="inline-flex min-h-[2.25rem] shrink-0 items-center rounded-full px-3.5 text-sm font-semibold"
                    :class="route().current(link.route) ? 'bg-brand-50 text-brand-700' : 'bg-surface-sunken text-ink'"
                >
                    {{ link.label }}
                </Link>
            </div>
        </nav>

        <FlashMessage floating />
    </div>
</template>
