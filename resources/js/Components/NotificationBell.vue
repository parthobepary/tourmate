<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { useShell } from '@/Composables/useShell';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useNotifications } from '@/Composables/useNotifications';

const { notifications, unreadCount, markRead, markAllRead } = useNotifications();

const open = ref(false);
const root = ref(null);

const count = computed(() => unreadCount.value);

// The tab at the bottom of a phone shows the same number.
const { unreadNotifications } = useShell();

watch(unreadCount, (value) => {
    unreadNotifications.value = value;
}, { immediate: true });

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
            class="circle-btn"
            :class="open ? '!bg-brand-50 !text-brand-600' : ''"
            title="Notifications"
            :aria-expanded="open"
            aria-haspopup="true"
            aria-label="Notifications"
            @click="toggle"
        >
            <AppIcon name="bell" />

            <span
                v-if="count > 0"
                class="count-badge"
            >
                {{ count > 9 ? '9+' : count }}
            </span>
        </button>

        <div
            v-if="open"
            class="absolute right-0 z-20 mt-2 w-[22rem] rounded-lg bg-surface-card p-2 shadow-raised"
        >
            <div class="flex items-center justify-between px-2 py-1">
                <span class="text-2xl font-bold text-ink">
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
                class="max-h-[60dvh] overflow-y-auto"
            >
                <li
                    v-for="notification in notifications"
                    :key="notification.id"
                    class="flex items-center gap-3 rounded-lg px-2 py-2.5 transition-colors hover:bg-surface-sunken"
                >
                    <button
                        type="button"
                        class="min-w-0 flex-1 text-left"
                        @click="goTo(notification)"
                    >
                        <p class="text-[15px] font-semibold leading-snug text-ink">
                            {{ notification.title }}
                        </p>

                        <p class="text-sm leading-snug text-ink-muted">
                            {{ notification.body }}
                        </p>
                    </button>

                    <button
                        v-if="! notification.is_read"
                        type="button"
                        class="flex size-8 shrink-0 items-center justify-center rounded-full hover:bg-line"
                        title="Mark as read"
                        aria-label="Mark as read"
                        @click="markRead(notification.id)"
                    >
                        <span class="size-3 rounded-full bg-brand-600" />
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
