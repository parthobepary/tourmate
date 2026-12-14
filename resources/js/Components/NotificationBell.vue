<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useNotifications } from '@/Composables/useNotifications';

const { notifications, unreadCount, markRead, markAllRead } = useNotifications();

const open = ref(false);
const root = ref(null);

const count = computed(() => unreadCount.value);

function toggle() {
    open.value = ! open.value;
}

function goTo(notification) {
    markRead(notification.id);

    open.value = false;

    if (notification.url) {
        router.visit(notification.url);
    }
}

/**
 * Close the dropdown when the click lands outside it.
 */
function onDocumentClick(event) {
    if (root.value && ! root.value.contains(event.target)) {
        open.value = false;
    }
}

/**
 * Close the dropdown on Escape — a keyboard user must be able to get
 * out of it without reaching for the mouse.
 */
function onKeydown(event) {
    if (event.key === 'Escape') {
        open.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div
        ref="root"
        class="relative"
    >
        <button
            type="button"
            class="relative inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center rounded-lg p-2 text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus:bg-surface-sunken focus:text-ink focus:outline-none"
            :aria-expanded="open"
            aria-haspopup="true"
            aria-label="Notifications"
            @click="toggle"
        >
            <svg
                class="h-6 w-6"
                stroke="currentColor"
                fill="none"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                />
            </svg>

            <span
                v-if="count > 0"
                class="absolute -right-0.5 -top-0.5 flex min-w-4 items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] font-semibold text-white"
            >
                {{ count > 9 ? '9+' : count }}
            </span>
        </button>

        <div
            v-if="open"
            class="absolute right-0 z-20 mt-2 w-80 rounded-xl bg-surface-card p-2 shadow-raised ring-1 ring-line"
        >
            <div class="flex items-center justify-between px-2 py-1">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted">
                    Notifications
                </span>

                <button
                    v-if="count > 0"
                    type="button"
                    class="inline-flex min-h-[2rem] items-center text-xs font-medium text-brand-700 hover:text-brand-800"
                    @click="markAllRead"
                >
                    Mark all read
                </button>
            </div>

            <p
                v-if="notifications.length === 0"
                class="px-2 py-6 text-center text-sm text-ink-muted"
            >
                Nothing new.
            </p>

            <ul
                v-else
                class="max-h-80 divide-y divide-line overflow-y-auto"
            >
                <li
                    v-for="notification in notifications"
                    :key="notification.id"
                    class="flex items-start gap-3 px-2 py-2"
                    :class="notification.is_read ? '' : 'bg-brand-50/40'"
                >
                    <button
                        type="button"
                        class="min-w-0 flex-1 text-left"
                        @click="goTo(notification)"
                    >
                        <p class="truncate text-sm font-medium text-ink">
                            {{ notification.title }}
                        </p>

                        <p class="text-xs text-ink-muted">
                            {{ notification.body }}
                        </p>
                    </button>

                    <button
                        v-if="! notification.is_read"
                        type="button"
                        class="shrink-0 text-[10px] font-medium text-brand-700 hover:text-brand-800"
                        @click="markRead(notification.id)"
                    >
                        Read
                    </button>
                </li>
            </ul>

            <div class="border-t border-line px-2 pt-2">
                <Link
                    :href="route('notifications.index')"
                    class="inline-flex min-h-[2rem] w-full items-center justify-center rounded-lg text-sm font-medium text-brand-700 transition-colors hover:bg-surface-sunken hover:text-brand-800"
                    @click="open = false"
                >
                    See all notifications
                </Link>
            </div>
        </div>
    </div>
</template>
