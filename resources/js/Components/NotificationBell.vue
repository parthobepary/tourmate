<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useNotifications } from '@/Composables/useNotifications';

const { notifications, dismiss, dismissAll } = useNotifications();

const count = computed(() => notifications.value.length);
</script>

<template>
    <div class="relative">
        <button
            type="button"
            class="relative inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center rounded-lg p-2 text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus:bg-surface-sunken focus:text-ink focus:outline-none"
            aria-label="Notifications"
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
            v-if="count > 0"
            class="absolute right-0 z-20 mt-2 w-80 rounded-xl bg-surface-card p-2 shadow-raised ring-1 ring-line"
        >
            <div class="flex items-center justify-between px-2 py-1">
                <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted">
                    Notifications
                </span>

                <button
                    type="button"
                    class="inline-flex min-h-[2rem] items-center text-xs font-medium text-brand-700 hover:text-brand-800"
                    @click="dismissAll"
                >
                    Clear all
                </button>
            </div>

            <ul class="max-h-80 divide-y divide-line overflow-y-auto">
                <li
                    v-for="notification in notifications"
                    :key="notification.id"
                    class="flex items-start gap-3 px-2 py-2"
                >
                    <Link
                        :href="notification.url"
                        class="min-w-0 flex-1"
                        @click="dismiss(notification.id)"
                    >
                        <p class="truncate text-sm font-medium text-ink">
                            {{ notification.title }}
                        </p>

                        <p class="text-xs text-ink-muted">
                            {{ notification.body }}
                        </p>
                    </Link>

                    <button
                        type="button"
                        class="shrink-0 text-ink-faint hover:text-ink-muted"
                        aria-label="Dismiss"
                        @click="dismiss(notification.id)"
                    >
                        <svg
                            class="h-4 w-4"
                            stroke="currentColor"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
