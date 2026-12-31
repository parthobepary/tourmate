<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import LanguageSwitch from '@/Components/LanguageSwitch.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useLocale } from '@/Composables/useLocale';
import { contributionLinks, shellSections, useShell } from '@/Composables/useShell';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * The menu: every section of the app and the account's own links.
 *
 * On a phone it fills the screen between the two bars. On a desktop it
 * is a panel under the avatar.
 */
const { menuOpen } = useShell();
const { t, money } = useLocale();

// Asked for when the menu opens rather than on every page.
const balance = ref(null);

const page = usePage();
const user = computed(() => page.props.auth.user);
const sections = computed(() => shellSections(user.value));

function onKeydown(event) {
    if (event.key === 'Escape') {
        menuOpen.value = false;
    }
}

// The page behind must not scroll while the menu is open over it.
watch(menuOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';

    if (open) {
        // Without an answer the menu shows no amount.
        window.axios.get(route('wallet.balance'))
            .then(({ data }) => { balance.value = data.balance; })
            .catch(() => { balance.value = null; });
    }
});

onMounted(() => document.addEventListener('keydown', onKeydown));

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <div v-if="menuOpen">
        <button
            type="button"
            class="fixed inset-0 top-14 hidden cursor-default md:block"
            tabindex="-1"
            aria-label="Close menu"
            @click="menuOpen = false"
        />

        <div
            class="fixed inset-x-0 bottom-0 top-14 overflow-y-auto overscroll-contain bg-surface-page p-3 pb-[calc(var(--tab-bar-space)+1rem)] md:absolute md:pb-3 md:bottom-auto md:left-auto md:right-4 md:top-[3.75rem] md:max-h-[calc(100dvh-5rem)] md:w-[22rem] md:rounded-lg md:bg-surface-card md:shadow-raised"
        >
            <h2 class="px-1 pb-3 text-2xl font-bold text-ink md:hidden">Menu</h2>

            <Link
                :href="route('profile.show', user.uuid)"
                class="card flex items-center gap-3 p-3 transition-colors hover:bg-surface-sunken"
            >
                <UserAvatar
                    :url="user.avatar_url"
                    :initials="user.initials"
                    :name="user.name"
                />

                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold text-ink">{{ user.name }}</span>
                    <span class="block text-sm text-ink-muted">See your profile</span>
                </span>
            </Link>

            <div class="mt-3 grid grid-cols-2 gap-2">
                <Link
                    prefetch
                    cache-for="5s"
                    v-for="section in sections"
                    :key="section.key"
                    :href="route(section.route)"
                    class="card flex flex-col gap-2 p-3 transition-colors hover:bg-surface-sunken md:flex-row md:items-center md:p-2 md:shadow-none"
                >
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-full text-white"
                        :class="section.tile"
                    >
                        <AppIcon :name="section.icon" class="!size-[1.1rem]" />
                    </span>

                    <span class="text-[15px] font-medium leading-tight text-ink">{{ t(section.label) }}</span>
                </Link>
            </div>

            <div class="mt-3 border-t border-line-strong pt-2 md:border-line">
                <Link
                    v-for="link in contributionLinks"
                    :key="link.route"
                    :href="route(link.route)"
                    class="menu-row"
                >
                    <span class="flex size-9 items-center justify-center rounded-full bg-line">
                        <AppIcon :name="link.icon" class="!size-5" />
                    </span>
                    {{ t(link.label) }}

                    <span
                        v-if="link.route === 'wallet.index' && balance !== null"
                        class="ml-auto text-sm font-semibold text-brand-700"
                    >
                        {{ money(balance) }}
                    </span>
                </Link>
            </div>

            <div class="mt-3 border-t border-line-strong pt-2 md:border-line">
                <div class="flex items-center justify-between px-2 py-1.5">
                    <span class="text-[15px] font-medium text-ink">{{ t('Language') }}</span>
                    <LanguageSwitch />
                </div>

                <Link :href="route('profile.edit')" class="menu-row">
                    <span class="flex size-9 items-center justify-center rounded-full bg-line">
                        <AppIcon name="settings" class="!size-5" />
                    </span>
                    {{ t('Settings') }}
                </Link>

                <Link :href="route('notifications.preferences')" class="menu-row">
                    <span class="flex size-9 items-center justify-center rounded-full bg-line">
                        <AppIcon name="bell" class="!size-5" />
                    </span>
                    {{ t('Notification settings') }}
                </Link>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="menu-row"
                >
                    <span class="flex size-9 items-center justify-center rounded-full bg-line">
                        <AppIcon name="logout" class="!size-5" />
                    </span>
                    {{ t('Log out') }}
                </Link>
            </div>
        </div>
    </div>
</template>
