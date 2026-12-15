<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useShell } from '@/Composables/useShell';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * The tabs at the bottom of a phone.
 *
 * Five slots with a word under each, the way Facebook's app does it:
 * home, trips, travellers, notifications and the menu. Writing a post
 * is the plus in the top bar, and the rest of the app is in the menu.
 */
const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const { menuOpen, unreadNotifications } = useShell();

const tabs = computed(() => [
    { key: 'home', label: 'Home', icon: 'home', href: route('posts.index'), active: route().current('posts.*') },
    { key: 'trips', label: 'Trips', icon: 'trips', href: route('tours.index'), active: route().current('tours.*') },
    { key: 'travellers', label: 'Travellers', icon: 'people', href: route('partners.index'), active: route().current('partners.*') },
    { key: 'notifications', label: 'Notifications', short: 'Alerts', icon: 'bell', href: route('notifications.index'), active: route().current('notifications.*'), count: unreadNotifications.value },
]);
</script>

<template>
    <nav
        class="bottom-bar"
        aria-label="Main"
    >
        <div class="bottom-bar-pill">
            <Link
                prefetch
                cache-for="5s"
                v-for="tab in tabs"
                :key="tab.key"
                :href="tab.href"
                class="bottom-tab"
                :class="tab.active && ! menuOpen ? 'bottom-tab-active' : 'text-ink-muted'"
                :aria-label="tab.count > 0 ? `${tab.label}, ${tab.count} unread` : tab.label"
                :aria-current="tab.active ? 'page' : undefined"
            >
                <div class="relative">
                    <AppIcon :name="tab.icon" class="!size-[1.15rem]" />

                    <b v-if="tab.count > 0" class="count-badge !-right-2 ring-2 ring-white">
                        {{ tab.count > 9 ? '9+' : tab.count }}
                    </b>
                </div>

                {{ tab.short ?? tab.label }}
            </Link>

            <button
                type="button"
                class="bottom-tab"
                :class="menuOpen ? 'bottom-tab-active' : 'text-ink-muted'"
                :aria-expanded="menuOpen"
                :aria-label="menuOpen ? 'Close menu' : 'Open menu'"
                @click="menuOpen = ! menuOpen"
            >
                <UserAvatar
                    class="!size-[1.15rem] !text-[7px]"
                    :url="user?.avatar_url"
                    :initials="user?.initials"
                    size="sm"
                />

                Menu
            </button>
        </div>
    </nav>
</template>
