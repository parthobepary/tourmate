<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChatHero from '@/Pages/Chat/Partials/ChatHero.vue';
import EmptyState from '@/Components/EmptyState.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { conversationColor } from '@/Composables/avatarColors';
import { groupTone, isGroup, roomMeta, typeLabel } from '@/Composables/conversationStatus';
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
const userName = computed(() => page.props.auth?.user?.name ?? '');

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

// The room the traveller has open. On a phone there is no room beside
// the list, so the hero is not shown at all and the first room is the
// one the panel describes.
const selectedRoom = computed(() => matchingRooms.value[0] ?? null);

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
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="page-title">Chat</h1>

                    <p class="mt-1.5 text-sm text-ink-muted">
                        <template v-if="unreadTotal > 0">
                            {{ unreadTotal }} unread {{ unreadTotal === 1 ? 'message' : 'messages' }} across your conversations.
                        </template>
                        <template v-else>
                            Every conversation you are part of — trip groups and direct messages.
                        </template>
                    </p>
                </div>

                <!-- The quick jump to a trip. -->
                <Link
                    :href="route('tours.create')"
                    class="btn-primary"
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
                            d="M12 4v16m8-8H4"
                        />
                    </svg>

                    Post a trip
                </Link>
            </div>
        </template>

        <!-- Two columns on a desktop: the rooms on the left, the colourful
             panel on the right. The panel is sticky rather than fixed, so
             the page still scrolls as one piece on a phone. -->
        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_26rem]">
            <!-- The list of rooms. It fills the column it is given, rather
                 than sitting in a narrow strip of whitespace. -->
            <div>
                <div class="px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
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
                            class="relative mb-5"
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

                        <div class="space-y-7">
                            <section
                                v-for="group in groups"
                                :key="group.key"
                            >
                                <!-- The group heading, on a coloured chip so
                                     the sections read apart at a glance. -->
                                <div class="mb-2.5 flex items-center gap-2 px-1">
                                    <span
                                        class="inline-flex min-h-[1.75rem] items-center gap-1.5 rounded-full px-2.5 text-xs font-semibold"
                                        :class="groupTone(group.key)"
                                    >
                                        {{ group.label }}
                                    </span>

                                    <span class="text-xs font-medium text-ink-faint">
                                        {{ group.rooms.length }}
                                    </span>
                                </div>

                                <!-- The rooms themselves. They sit in one
                                     continuous panel, the way Facebook
                                     lists them, rather than as a stack
                                     of separate cards. -->
                                <ul
                                    class="divide-y divide-line overflow-hidden rounded-card border border-line bg-surface-card shadow-card"
                                >
                                    <li
                                        v-for="conversation in group.rooms"
                                        :key="conversation.id"
                                        class="relative"
                                    >
                                        <!-- The room's own colour as a stripe
                                             down the edge of the row. It is
                                             what makes the list colourful
                                             without making it loud. -->
                                        <span
                                            class="absolute inset-y-0 left-0 w-1"
                                            :class="conversationColor(conversation).bar"
                                            aria-hidden="true"
                                        />

                                        <Link
                                            :href="route('chat.show', conversation.id)"
                                            class="group flex items-center gap-3 py-3 pl-5 pr-3 transition-colors hover:bg-surface-sunken sm:gap-4 sm:py-4 sm:pl-6 sm:pr-4"
                                            :class="conversation.unread_count > 0 ? 'bg-brand-50/40' : ''"
                                        >
                                            <div class="relative shrink-0">
                                                <UserAvatar
                                                    :url="conversation.avatar_url"
                                                    :initials="conversation.initials"
                                                    :name="conversation.name"
                                                    size="inbox"
                                                    :tone="conversationColor(conversation)"
                                                />

                                                <!-- The badge sits on the
                                                     corner of the row
                                                     rather than the
                                                     avatar, so it is not
                                                     a speck on a phone. -->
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
                                                         actually is. The pill takes
                                                         the room's own colour, so
                                                         the list reads as a set of
                                                         coloured rooms. -->
                                                    <span
                                                        class="pill"
                                                        :class="[
                                                            conversationColor(conversation).soft,
                                                            conversationColor(conversation).accent,
                                                            conversationColor(conversation).ring,
                                                        ]"
                                                    >
                                                        {{ typeLabel(conversation.type) }}
                                                    </span>

                                                    <!-- The count only fits on a
                                                         wider screen. On a phone
                                                         the type pill already
                                                         says what the room is,
                                                         and the extra line
                                                         makes every row taller
                                                         than it needs to be. -->
                                                    <span class="hidden text-xs text-ink-faint sm:inline">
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

            <!-- The colourful panel. It is hidden on a phone, where the
                 list is the whole page. -->
            <ChatHero
                v-if="rooms.length > 0"
                class="hidden lg:flex"
                :room="selectedRoom"
                :room-count="rooms.length"
                :unread-total="unreadTotal"
                :user-name="userName"
                :rooms="rooms"
            />
        </div>
    </AuthenticatedLayout>
</template>
