<script setup>
import { provide, ref, watch } from 'vue';
import AppLogo from '@/Components/AppLogo.vue';
import BottomTabBar from '@/Components/BottomTabBar.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import NavLink from '@/Components/NavLink.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);

// The width of the page heading.
//
// The heading has to sit on the same column as the content below it, or
// the title floats off to one side of a wide bar while the cards it
// belongs to are narrow and centred. The page says how wide its body
// is and the heading follows it.
const headerWidth = ref('max-w-7xl');

// The heading component reports the width of the page's body, so the
// page declares it once — on its own content — and the bar above it
// lines up.
provide('header-width', headerWidth);

// Pages like the chat room manage their own scrolling and want the full
// height of the window, with the navigation pinned at the top.
const props = defineProps({
    fullHeight: {
        type: Boolean,
        default: false,
    },
    // The mobile tab bar. It is off on the pages that are already a full
    // screen app of their own.
    showTabBar: {
        type: Boolean,
        default: true,
    },
    // The width of the heading, for the pages that draw their own
    // heading instead of using the shared one.
    headerWidth: {
        type: String,
        default: null,
    },
});

// The prop wins over the width the heading reported, because the page
// said so directly.
watch(
    () => props.headerWidth,
    (width) => {
        if (width) {
            headerWidth.value = width;
        }
    },
    { immediate: true },
);
</script>

<template>
    <div
        class="bg-surface-page"
        :class="fullHeight ? 'flex h-dvh flex-col overflow-hidden' : 'flex h-dvh flex-col overflow-hidden'"
    >
            <nav
                class="shrink-0 bg-surface-card"
            >
                <!-- The mobile bar. On a phone the top of the page is one
                     thin strip — the logo on one side, the bell and the
                     menu on the other — the way a phone's own apps do it.
                     The big navigation below is for the wider screens. -->
                <div
                    class="flex h-14 items-center justify-between px-4 sm:hidden"
                >
                    <Link :href="route('dashboard')">
                        <AppLogo mark-only />
                    </Link>

                    <div class="flex items-center gap-1">
                        <NotificationBell />

                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center rounded-lg p-2 text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus:bg-surface-sunken focus:text-ink focus:outline-none"
                            aria-label="Open menu"
                            :aria-expanded="showingNavigationDropdown"
                            @click="
                                showingNavigationDropdown =
                                    !showingNavigationDropdown
                            "
                        >
                            <svg
                                class="size-6"
                                stroke="currentColor"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.75"
                                    d="M4 6h16M4 12h16M4 18h16"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Primary Navigation Menu -->
                <div
                    class="mx-auto hidden max-w-7xl px-4 sm:px-6 sm:block lg:px-8"
                >
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <AppLogo />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden items-stretch space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>

                                <NavLink
                                    :href="route('tours.index')"
                                    :active="route().current('tours.index')"
                                >
                                    Trips
                                </NavLink>

                                <NavLink
                                    :href="route('posts.index')"
                                    :active="route().current('posts.index', 'posts.show', 'posts.create', 'posts.edit')"
                                >
                                    Feed
                                </NavLink>

                                <NavLink
                                    :href="route('chat.index')"
                                    :active="route().current('chat.index', 'chat.show')"
                                >
                                    Chat
                                </NavLink>

                                <NavLink
                                    :href="route('buses.index')"
                                    :active="route().current('buses.index')"
                                >
                                    Buses
                                </NavLink>

                                <NavLink
                                    :href="route('places.index')"
                                    :active="route().current('places.index', 'places.show', 'places.saved.list')"
                                >
                                    Places
                                </NavLink>

                                <NavLink
                                    :href="route('accommodations.index')"
                                    :active="route().current('accommodations.index', 'accommodations.show')"
                                >
                                    Stay
                                </NavLink>

                                <NavLink
                                    :href="route('guides.index')"
                                    :active="route().current('guides.index', 'guides.show')"
                                >
                                    Guides
                                </NavLink>

                                <NavLink
                                    :href="route('partners.index')"
                                    :active="route().current('partners.index')"
                                >
                                    Travellers
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <NotificationBell />

                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-lg">
                                            <button
                                                type="button"
                                                class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-transparent bg-surface-card px-3 py-2 text-sm font-medium leading-4 text-ink-muted transition-colors hover:text-ink focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profile
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Dashboard
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('tours.index')"
                            :active="route().current('tours.index')"
                        >
                            Trips
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('posts.index')"
                            :active="route().current('posts.index', 'posts.show', 'posts.create', 'posts.edit')"
                        >
                            Feed
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('chat.index')"
                            :active="route().current('chat.index', 'chat.show')"
                        >
                            Chat
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('buses.index')"
                            :active="route().current('buses.index')"
                        >
                            Buses
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('places.index')"
                            :active="route().current('places.index', 'places.show', 'places.saved.list')"
                        >
                            Places
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('accommodations.index')"
                            :active="route().current('accommodations.index', 'accommodations.show')"
                        >
                            Stay
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('guides.index')"
                            :active="route().current('guides.index', 'guides.show')"
                        >
                            Guides
                        </ResponsiveNavLink>

                        <ResponsiveNavLink
                            :href="route('partners.index')"
                            :active="route().current('partners.index')"
                        >
                            Travellers
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div
                        class="border-t border-line pb-1 pt-4"
                    >
                        <div class="px-4">
                            <div
                                class="text-base font-medium text-ink"
                            >
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-ink-muted">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <div class="flex items-center justify-between px-4 py-2">
                                <span class="text-sm font-medium text-ink-muted">
                                    Notifications
                                </span>

                                <NotificationBell />
                            </div>

                            <ResponsiveNavLink
                                :href="route('notifications.index')"
                                :active="route().current('notifications.index')"
                            >
                                All notifications
                            </ResponsiveNavLink>

                            <ResponsiveNavLink
                                :href="route('billing.subscription')"
                                :active="route().current('billing.subscription')"
                            >
                                Subscription
                            </ResponsiveNavLink>

                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <!-- On a phone the title is left out. The thin bar at the top
                 already says where you are, and the space is better given
                 to the page's own content. -->
            <header
                class="hidden shrink-0 bg-surface-card sm:block"
                v-if="$slots.header"
            >
                <div
                    class="mx-auto px-4 sm:px-6 lg:px-8"
                    :class="[headerWidth, fullHeight ? 'py-3 sm:py-6' : 'py-6']"
                >
                    <slot name="header" />
                </div>
            </header>

            <!-- The message the server sends back after something
                 happens. It sits above the page content rather than
                 inside it, so it does not push the page around and it
                 is visible on every page that has one. -->
            <div
                v-if="! fullHeight"
                class="shrink-0 bg-surface-card"
            >
                <div
                    class="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8"
                >
                    <FlashMessage />
                </div>
            </div>

            <!-- Page Content -->
            <!-- The content scrolls inside itself rather than pushing the
                 page taller, so the bar at the bottom stays where it is
                 while the page moves under it. -->
            <main
                class="min-h-0 flex-1 overflow-y-auto"
                :class="fullHeight ? 'flex flex-col overflow-hidden' : ''"
            >
                <slot />
            </main>

            <!-- The bar is a flex child of the layout, not a fixed
                 overlay. The flex chain then makes room for it on its
                 own, so the chat composer is never covered by it. -->
            <BottomTabBar
                v-if="props.showTabBar"
                class="shrink-0"
            />
    </div>
</template>
