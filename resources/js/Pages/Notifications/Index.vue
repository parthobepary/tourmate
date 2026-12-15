<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { timeAgo } from '@/Composables/useTimeAgo';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';

const props = defineProps({
    // The paginator from Laravel, passed straight through.
    notifications: {
        type: Object,
        required: true,
    },
    unread_count: {
        type: Number,
        default: 0,
    },
    categories: {
        type: Object,
        default: () => ({}),
    },
});

// Which category is being looked at. "all" shows everything.
const category = ref('all');

const visible = computed(() => {
    if (category.value === 'all') {
        return props.notifications.data;
    }

    return props.notifications.data.filter(
        (notification) => notification.category === category.value,
    );
});

const form = useForm({});

// The count in the nav and the count on this page must not drift
// apart, so the local count is the one that is shown.
const unread = ref(props.unread_count);

function markRead(notification) {
    if (notification.is_read) {
        return;
    }

    form.patch(
        `/notifications/${notification.id}/read`,
        {
            preserveScroll: true,
            onSuccess: () => {
                notification.is_read = true;
                unread.value = Math.max(0, unread.value - 1);
            },
        },
    );
}

function markAllRead() {
    form.patch('/notifications/read-all', {
        preserveScroll: true,
        onSuccess: () => {
            props.notifications.data.forEach((notification) => {
                notification.is_read = true;
            });

            unread.value = 0;
        },
    });
}

function goTo(notification) {
    markRead(notification);

    if (notification.url) {
        router.visit(notification.url);
    }
}

// The filters are the categories that actually appear in this person's
// list, so a category with nothing in it is not offered.
const filters = computed(() => {
    const used = new Set(props.notifications.data.map((n) => n.category));

    return [
        { key: 'all', label: 'All', count: props.notifications.data.length },
        ...Object.entries(props.categories)
            .filter(([key]) => used.has(key))
            .map(([key, label]) => ({
                key,
                label,
                count: props.notifications.data.filter((n) => n.category === key).length,
            })),
    ];
});
</script>

<template>
    <Head title="Notifications" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Notifications" width="max-w-3xl">
                <template #description>
                    <template v-if="unread > 0">
                        {{ unread }} unread.
                    </template>
                    <template v-else>
                        You are all caught up.
                    </template>
                </template>

                <Link
                    :href="route('notifications.preferences')"
                    class="btn-secondary"
                >
                    Settings
                </Link>

                <button
                    v-if="unread > 0"
                    type="button"
                    class="btn-ghost"
                    :disabled="form.processing"
                    @click="markAllRead"
                >
                    Mark all read
                </button>
            </PageHeader>
        </template>

        <div class="page-gutter page-body">
            <div class="mx-auto max-w-3xl">

                <div
                    v-if="filters.length > 2"
                    class="card chip-row mb-3 !border-t-0"
                >
                    <button
                        v-for="filter in filters"
                        :key="filter.key"
                        type="button"
                        class="chip"
                        :class="category === filter.key ? 'chip-active' : ''"
                        @click="category = filter.key"
                    >
                        {{ filter.label }}
                        <span class="text-xs text-ink-faint">{{ filter.count }}</span>
                    </button>
                </div>

                <EmptyState
                    v-if="visible.length === 0"
                    title="Nothing here yet"
                    description="When somebody applies to your trip, sends you a message or likes one of your posts, it will show up here."
                >
                    <template #icon>
                        <svg
                            class="h-5 w-5"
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
                    </template>
                </EmptyState>

                <ul
                    v-else
                    class="card p-2"
                >
                    <li
                        v-for="notification in visible"
                        :key="notification.id"
                        class="flex items-center gap-3 rounded-lg p-2 transition-colors hover:bg-surface-sunken"
                    >
                        <span
                            class="flex size-12 shrink-0 items-center justify-center rounded-full"
                            :class="notification.is_read ? 'bg-line text-ink-muted' : 'bg-brand-600 text-white'"
                        >
                            <AppIcon name="bell" />
                        </span>

                        <button
                            type="button"
                            class="min-w-0 flex-1 text-left"
                            @click="goTo(notification)"
                        >
                            <p class="text-[15px] font-semibold leading-snug text-ink">
                                {{ notification.title }}
                            </p>

                            <p class="mt-0.5 text-sm text-ink-muted">
                                {{ notification.body }}
                            </p>

                            <p class="mt-0.5 text-[13px]" :class="notification.is_read ? 'text-ink-muted' : 'font-semibold text-brand-600'">
                                {{ notification.category_label }}
                                <span v-if="notification.category_label" aria-hidden="true">· </span>
                                {{ timeAgo(notification.created_at) }}
                            </p>
                        </button>

                        <button
                            v-if="! notification.is_read"
                            type="button"
                            class="flex size-9 shrink-0 items-center justify-center rounded-full hover:bg-line"
                            title="Mark as read"
                            aria-label="Mark as read"
                            :disabled="form.processing"
                            @click="markRead(notification)"
                        >
                            <span class="size-3 rounded-full bg-brand-600" />
                        </button>
                    </li>
                </ul>

                <PaginationLinks
                    :paginator="notifications"
                    noun="notifications"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
