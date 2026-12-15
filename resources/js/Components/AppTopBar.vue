<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AppLogo from '@/Components/AppLogo.vue';
import AppMenu from '@/Components/AppMenu.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useShell } from '@/Composables/useShell';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';

/**
 * The bar at the top of every signed-in page.
 *
 * On a desktop: the logo and the search on the left, the main sections
 * as icons in the middle, and the round buttons on the right. On a
 * phone: the wordmark, and three round buttons. The sections move to
 * the bar at the bottom.
 */
defineProps({
    // The chat room draws its own bar on a phone.
    hideOnPhone: { type: Boolean, default: false },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const { menuOpen } = useShell();

const tabs = [
    { label: 'Home', icon: 'home', route: 'posts.index', match: 'posts.*' },
    { label: 'Trips', icon: 'trips', route: 'tours.index', match: 'tours.*' },
    { label: 'Travellers', icon: 'people', route: 'partners.index', match: 'partners.*' },
    { label: 'Stay', icon: 'stay', route: 'accommodations.index', match: 'accommodations.*' },
    { label: 'Guides', icon: 'guide', route: 'guides.index', match: 'guides.*' },
];

const term = ref('');
const searching = ref(false);
const phoneSearch = ref(null);

async function openSearch() {
    searching.value = ! searching.value;

    await nextTick();

    phoneSearch.value?.focus();
}

function search() {
    const q = term.value.trim();

    searching.value = false;

    router.get(route('tours.index'), q === '' ? {} : { q });
}
</script>

<template>
    <div
        class="sticky top-0 z-sheet shrink-0 bg-surface-card shadow-bar"
        :class="hideOnPhone ? 'hidden md:block' : ''"
    >
        <!-- The phone's bar. -->
        <div class="flex h-14 items-center justify-between px-3 md:hidden">
            <Link
                :href="route('posts.index')"
                aria-label="TourMate home"
            >
                <AppLogo mark-only />
            </Link>

            <div class="flex items-center gap-2">
                <Link
                    :href="route('posts.create')"
                    class="circle-btn circle-btn-sm"
                    aria-label="Create post"
                >
                    <AppIcon name="plus" class="!size-[1.1rem]" />
                </Link>

                <button
                    type="button"
                    class="circle-btn circle-btn-sm"
                    aria-label="Search trips"
                    :aria-expanded="searching"
                    @click="openSearch"
                >
                    <AppIcon :name="searching ? 'close' : 'search'" class="!size-4" />
                </button>

                <Link
                    :href="route('chat.index')"
                    class="circle-btn circle-btn-sm"
                    aria-label="Chat"
                >
                    <AppIcon name="chat" class="!size-[1.1rem]" />
                </Link>
            </div>
        </div>

        <form
            v-if="searching"
            class="px-3 pb-3 md:hidden"
            role="search"
            @submit.prevent="search"
        >
            <input
                ref="phoneSearch"
                v-model="term"
                type="search"
                placeholder="Search trips"
                aria-label="Search trips"
                class="h-10 w-full rounded-full border-0 bg-surface-sunken px-4 text-base text-ink placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-brand-500"
            >
        </form>

        <!-- The wide bar. -->
        <div class="hidden h-14 items-center justify-between gap-2 px-4 md:flex">
            <div class="flex flex-1 items-center gap-2">
                <Link
                    :href="route('posts.index')"
                    aria-label="TourMate home"
                >
                    <AppLogo mark-only />
                </Link>

                <form
                    class="relative hidden lg:block"
                    role="search"
                    @submit.prevent="search"
                >
                    <AppIcon
                        name="search"
                        class="pointer-events-none absolute left-3 top-1/2 !size-4 -translate-y-1/2 text-ink-muted"
                    />

                    <input
                        v-model="term"
                        type="search"
                        placeholder="Search trips"
                        aria-label="Search trips"
                        class="h-10 w-48 rounded-full border-0 bg-surface-sunken pl-9 pr-3 text-[15px] text-ink placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-brand-500 xl:w-60"
                    >
                </form>
            </div>

            <nav
                class="flex h-full items-stretch"
                aria-label="Main"
            >
                <Link
                    prefetch
                    cache-for="5s"
                    v-for="tab in tabs"
                    :key="tab.route"
                    :href="route(tab.route)"
                    :title="tab.label"
                    :aria-label="tab.label"
                    :aria-current="route().current(tab.match) ? 'page' : undefined"
                    class="relative flex w-14 items-center justify-center py-1 lg:w-20 xl:w-28"
                    :class="route().current(tab.match) ? 'text-brand-600' : 'text-ink-muted'"
                >
                    <span
                        class="flex h-full w-full items-center justify-center rounded-lg transition-colors"
                        :class="route().current(tab.match) ? '' : 'hover:bg-surface-sunken'"
                    >
                        <AppIcon :name="tab.icon" />
                    </span>

                    <span
                        v-if="route().current(tab.match)"
                        class="absolute inset-x-0 bottom-0 h-[3px] rounded-t bg-brand-600"
                    />
                </Link>
            </nav>

            <div class="flex flex-1 items-center justify-end gap-2">
                <Link
                    :href="route('chat.index')"
                    class="circle-btn"
                    :class="route().current('chat.*') ? '!bg-brand-50 !text-brand-600' : ''"
                    title="Chat"
                    aria-label="Chat"
                >
                    <AppIcon name="chat" />
                </Link>

                <NotificationBell />

                <button
                    type="button"
                    class="relative rounded-full"
                    title="Menu"
                    aria-label="Open menu"
                    :aria-expanded="menuOpen"
                    @click="menuOpen = ! menuOpen"
                >
                    <UserAvatar
                        :url="user.avatar_url"
                        :initials="user.initials"
                        :name="user.name"
                    />

                    <span
                        class="absolute -bottom-0.5 -right-0.5 flex size-4 items-center justify-center rounded-full bg-line text-ink ring-2 ring-surface-card"
                    >
                        <AppIcon name="down" class="!size-2.5" />
                    </span>
                </button>
            </div>
        </div>

        <AppMenu />
    </div>
</template>
