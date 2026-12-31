<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/Composables/useLocale';
import { isCurrent, shellSections } from '@/Composables/useShell';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * The shortcuts down the left of a wide screen.
 */
const { t } = useLocale();
const page = usePage();
const user = computed(() => page.props.auth.user);
const sections = computed(() => shellSections(user.value));
</script>

<template>
    <nav
        class="sticky top-14 hidden h-[calc(100dvh-3.5rem)] w-64 shrink-0 overflow-y-auto px-2 py-4 [scrollbar-width:thin] xl:block 2xl:w-80"
        aria-label="Shortcuts"
    >
        <Link :href="route('profile.show', user.uuid)" class="menu-row">
            <UserAvatar
                :url="user.avatar_url"
                :initials="user.initials"
                :name="user.name"
                size="sm"
            />
            <span class="truncate">{{ user.name }}</span>
        </Link>

        <Link
            prefetch
            cache-for="5s"
            v-for="section in sections"
            :key="section.key"
            :href="route(section.route)"
            class="menu-row"
            :class="isCurrent(section) ? 'bg-black/5 font-semibold' : ''"
            :aria-current="isCurrent(section) ? 'page' : undefined"
        >
            <span
                class="flex size-8 shrink-0 items-center justify-center rounded-full text-white"
                :class="section.tile"
            >
                <AppIcon :name="section.icon" class="!size-[1.1rem]" />
            </span>
            {{ t(section.label) }}
        </Link>
    </nav>
</template>
