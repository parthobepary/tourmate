<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AppTopBar from '@/Components/AppTopBar.vue';
import BottomTabBar from '@/Components/BottomTabBar.vue';
import AppLogo from '@/Components/AppLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import LanguageSwitch from '@/Components/LanguageSwitch.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const links = [
    { route: 'posts.index', label: 'Feed' },
    { route: 'tours.index', label: 'Trips' },
    { route: 'partners.index', label: 'Travellers' },
    { route: 'guides.index', label: 'Guides' },
    { route: 'accommodations.index', label: 'Stay' },
    { route: 'places.index', label: 'Places' },
    { route: 'buses.index', label: 'Buses' },
];

// The rest, under "More" on a wide screen.
const moreLinks = [
    { route: 'destinations.index', label: 'Destinations' },
    { route: 'blog.index', label: 'Blog' },
    { route: 'shop.index', label: 'Shop' },
    { route: 'about', label: 'About' },
    { route: 'contact', label: 'Contact' },
    { route: 'privacy', label: 'Privacy policy' },
];

const { t } = useLocale();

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
            <!-- One width on every page, whatever the width of the body, so
                 the links do not move from one page to the next. -->
            <div
                class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-3 px-3 sm:px-4 lg:px-6"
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
                        {{ t(link.label) }}
                    </Link>

                    <Dropdown class="hidden lg:block">
                        <template #trigger>
                            <button
                                type="button"
                                class="inline-flex min-h-[2.5rem] items-center gap-1 rounded-lg px-3 font-semibold transition-colors"
                                :class="moreLinks.some((link) => route().current(link.route)) ? 'bg-brand-50 text-brand-700' : 'text-ink-muted hover:bg-surface-sunken'"
                            >
                                {{ t('More') }}
                                <AppIcon name="down" class="!size-3.5" />
                            </button>
                        </template>

                        <template #content>
                            <DropdownLink v-for="link in moreLinks" :key="link.route" :href="route(link.route)">
                                {{ t(link.label) }}
                            </DropdownLink>

                            <div class="mt-1 border-t border-line px-4 py-2 xl:hidden">
                                <LanguageSwitch />
                            </div>
                        </template>
                    </Dropdown>

                    <!-- Between these widths the bar is full, and the
                         switch is under "More" instead. -->
                    <LanguageSwitch class="lg:hidden xl:inline-flex" />

                    <Link :href="route('login')" class="btn-primary">
                        {{ t('Log in') }}
                    </Link>

                    <Link :href="route('register')" class="btn-secondary hidden sm:inline-flex">
                        {{ t('Sign up') }}
                    </Link>
                </div>
            </div>

            <!-- The same links on a smaller screen, in a row that scrolls
                 sideways. -->
            <div class="scroll-hidden flex gap-1 overflow-x-auto px-3 pb-2 lg:hidden">
                <Link
                    v-for="link in [...links, ...moreLinks]"
                    :key="link.route"
                    :href="route(link.route)"
                    class="inline-flex min-h-[2.25rem] shrink-0 items-center rounded-full px-3.5 text-sm font-semibold"
                    :class="route().current(link.route) ? 'bg-brand-50 text-brand-700' : 'bg-surface-sunken text-ink'"
                >
                    {{ t(link.label) }}
                </Link>
            </div>
        </nav>

        <FlashMessage floating />
    </div>
</template>
