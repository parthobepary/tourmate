<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { isGroup, typeLabel } from '@/Composables/conversationStatus';
import { timeAgo } from '@/Composables/useTimeFormatting';
import { useChatGroups } from '@/Composables/useChatGroups';
import { messagePreview } from '@/Composables/useMessagePreview';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useInbox } from '@/Composables/useInbox';

const props = defineProps({
    conversations: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

// The server's copy, updated live as messages arrive.
const rooms = ref(props.conversations.map((conversation) => ({ ...conversation })));

// Inertia keeps the component alive across a reload, so the copy is taken
// again whenever the server sends a fresh list.
watch(
    () => props.conversations,
    (conversations) => {
        rooms.value = conversations.map((conversation) => ({ ...conversation }));
    },
);

useInbox(
    rooms,
    (conversationId, message) => {
        const room = rooms.value.find((item) => item.id === conversationId);

        if (! room) {
            return;
        }

        // A message can arrive twice — once over the websocket and again
        // in a page reload — so a repeat of the room's last message is
        // ignored.
        if (room.last_message_id === message.id) {
            return;
        }

        room.last_message = messagePreview(message);
        room.last_message_at = message.created_at;
        room.last_message_id = message.id;

        // A person's own message is not unread for them.
        if (message.sender?.id !== currentUserId.value) {
            room.unread_count = (room.unread_count ?? 0) + 1;
        }
    },
);

// The search text. The inbox can grow long, so the rooms are filtered by
// name or by their last message.
const search = ref('');

// The ordering and the day grouping are derived from the rooms, so a new
// message moves its room to the top on its own.
const { groups, matchingRooms, unreadTotal } = useChatGroups(rooms, search);

const isSearching = computed(() => search.value.trim() !== '');

/**
 * The line under the room name.
 *
 * The type is already a pill beside this, so the line says what the room
 * is about instead. A solo trip room says so plainly rather than calling
 * one person a group of one.
 */
function roomMeta(conversation) {
    if (! isGroup(conversation)) {
        return 'A conversation with one person';
    }

    const count = conversation.member_count ?? 0;

    if (count <= 1) {
        return 'Your trip — waiting for travellers';
    }

    return count === 2 ? 'You and one traveller' : `You and ${count - 1} travellers`;
}

/**
 * The preview line of a room.
 *
 * A room with no messages of its own shows what it is instead of the
 * word "No messages yet", which reads like something went wrong.
 */
function roomPreview(conversation) {
    if (conversation.last_message) {
        return conversation.last_message;
    }

    return isGroup(conversation)
        ? 'No messages yet — say hello to the group'
        : 'No messages yet — start the conversation';
}
</script>

<template>
    <Head title="Chat" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Chat"
                :description="
                    unreadTotal > 0
                        ? `${unreadTotal} unread ${unreadTotal === 1 ? 'message' : 'messages'} across your conversations.`
                        : 'Every conversation you are part of — trip groups and direct messages.'
                "
            />
        </template>

        <div class="py-8 sm:py-12">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <EmptyState
                    v-if="rooms.length === 0"
                    title="No conversations yet"
                    description="When you post a trip or someone joins one, the group chat shows up here."
                >
                    <template #icon>
                        <svg
                            class="size-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"
                            />
                        </svg>
                    </template>

                    <Link :href="route('tours.index')" class="btn-primary">
                        Browse trips
                    </Link>
                </EmptyState>

                <EmptyState
                    v-else-if="matchingRooms.length === 0"
                    title="Nothing matches that"
                    description="Try a different name, or a word from one of the messages."
                >
                    <template #icon>
                        <svg
                            class="size-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"
                            />
                        </svg>
                    </template>

                    <button
                        type="button"
                        class="btn-secondary"
                        @click="search = ''"
                    >
                        Clear search
                    </button>
                </EmptyState>

                <template v-else>
                    <!-- The search box only appears once there is enough to
                         search, so the page is not cluttered on a first
                         visit. -->
                    <div
                        v-if="rooms.length > 4"
                        class="relative mb-6"
                    >
                        <svg
                            class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-faint"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"
                            />
                        </svg>

                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search conversations"
                            aria-label="Search conversations"
                            class="input pl-9"
                        >

                        <button
                            v-if="isSearching"
                            type="button"
                            aria-label="Clear search"
                            class="absolute right-2 top-1/2 flex size-7 -translate-y-1/2 items-center justify-center rounded-md text-ink-faint transition-colors hover:bg-surface-sunken hover:text-ink"
                            @click="search = ''"
                        >
                            <svg
                                class="size-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-8">
                        <section
                            v-for="group in groups"
                            :key="group.key"
                        >
                            <div class="mb-3 flex items-center gap-2 px-1">
                                <h2 class="text-xs font-semibold uppercase tracking-wide text-ink-faint">
                                    {{ group.label }}
                                </h2>

                                <span class="pill bg-surface-sunken text-ink-muted ring-line">
                                    {{ group.rooms.length }}
                                </span>
                            </div>

                            <ul class="space-y-2">
                                <li
                                    v-for="conversation in group.rooms"
                                    :key="conversation.id"
                                >
                                    <Link
                                        :href="route('chat.show', conversation.id)"
                                        class="card group flex items-center gap-3 p-3 transition-colors hover:border-brand-100 hover:bg-surface-sunken sm:gap-4 sm:p-4"
                                    >
                                        <div class="relative shrink-0">
                                            <UserAvatar
                                                :url="conversation.avatar_url"
                                                :initials="conversation.initials"
                                                :name="conversation.name"
                                                size="inbox"
                                            />

                                            <!-- The badge sits on the corner of
                                                 the row rather than the
                                                 avatar, so it is not a
                                                 speck on a phone. -->
                                            <span
                                                v-if="conversation.unread_count > 0"
                                                class="absolute -right-2 -top-2 flex min-w-[1.25rem] items-center justify-center rounded-full bg-brand-600 px-1.5 text-[10px] font-bold leading-[1.25rem] text-white ring-2 ring-surface-card"
                                            >
                                                {{ conversation.unread_count > 99 ? '99+' : conversation.unread_count }}
                                            </span>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-baseline justify-between gap-2">
                                                <p
                                                    class="truncate text-ink"
                                                    :class="conversation.unread_count > 0 ? 'font-semibold' : 'font-medium'"
                                                >
                                                    {{ conversation.name }}
                                                </p>

                                                <span
                                                    class="shrink-0 text-xs"
                                                    :class="conversation.unread_count > 0 ? 'font-medium text-brand-700' : 'text-ink-faint'"
                                                >
                                                    {{ timeAgo(conversation.last_message_at) }}
                                                </span>
                                            </div>

                                            <p
                                                class="mt-0.5 truncate text-sm"
                                                :class="conversation.unread_count > 0 ? 'font-medium text-ink' : 'text-ink-muted'"
                                            >
                                                {{ roomPreview(conversation) }}
                                            </p>

                                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1">
                                                <!-- A word reads better than a
                                                     10px glyph on a badge, and
                                                     it says what the room
                                                     actually is. -->
                                                <span class="pill bg-surface-sunken text-ink-muted ring-line">
                                                    {{ typeLabel(conversation.type) }}
                                                </span>

                                                <span class="text-xs text-ink-faint">
                                                    {{ roomMeta(conversation) }}
                                                </span>
                                            </div>
                                        </div>

                                        <!-- A muted room shows an icon rather
                                             than a word, so the row height
                                             stays even. -->
                                        <svg
                                            v-if="conversation.muted"
                                            class="size-4 shrink-0 text-ink-faint"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            title="Muted"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M9 10V5a3 3 0 013-3m8 8v6m-4-4h4m-8.5-3a3 3 0 00-5.6-1.5M3 3l18 18M21 12a9 9 0 11-3.5-7.1"
                                            />
                                        </svg>

                                        <svg
                                            class="size-4 shrink-0 text-ink-faint opacity-0 transition-opacity group-hover:opacity-100"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            aria-hidden="true"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M9 5l7 7-7 7"
                                            />
                                        </svg>
                                    </Link>
                                </li>
                            </ul>
                        </section>
                    </div>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
