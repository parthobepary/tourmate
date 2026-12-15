<script setup>
import UserAvatar from '@/Components/UserAvatar.vue';
import { conversationColor } from '@/Composables/avatarColors';
import { roomMeta, typeLabel } from '@/Composables/conversationStatus';
import { timeAgo } from '@/Composables/useTimeFormatting';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // The room the traveller has picked in the list.
    room: {
        type: Object,
        default: null,
    },
    // Every room on the page, so the traveller can jump between them
    // without going back to the list.
    rooms: {
        type: Array,
        default: () => [],
    },
    // How many messages are unread across the whole inbox.
    unreadTotal: {
        type: Number,
        default: 0,
    },
    // The traveller's own name.
    userName: {
        type: String,
        default: '',
    },
});

/**
 * The colours of the room on show. The panel and the list row share them,
 * so the page reads as one thing.
 */
const tone = computed(() => conversationColor(props.room));

/**
 * The wash behind the panel. It is built from the room's own colour, so
 * the panel changes with the room the traveller is reading.
 */
const gradient = computed(() => `bg-gradient-to-br ${tone.value.wash}`);

/**
 * The preview line of a room.
 *
 * A room with no messages of its own says what it is instead of the
 * words "No messages yet", which read like something went wrong.
 */
function preview(conversation) {
    return conversation.last_message || 'No messages yet — say hello';
}
</script>

<template>
    <!-- The panel. It sits in the right-hand column of the page's own
         container, so it is a card like everything else — the room's
         colour washes it, rather than the room's colour running off the
         edge of the screen.

         It is sticky and no taller than the space the page header
         leaves it, so it stays beside the room list however far down
         the list the reader has gone. -->
    <aside
        class="relative flex min-h-0 flex-col overflow-hidden rounded-card border border-line shadow-card lg:sticky lg:top-[4.75rem] lg:h-[calc(100vh-6rem)]"
        :class="tone.tint"
    >
            <!-- The coloured wash behind the panel. Two radial blooms over a
                 flat tint, so it reads as light rather than as a gradient
                 band. -->
            <div
                class="pointer-events-none absolute inset-0 overflow-hidden"
                :class="gradient"
                aria-hidden="true"
            >
                <div
                    class="absolute -left-16 -top-16 size-64 rounded-full opacity-40 blur-3xl"
                    :class="tone.bloom"
                />
                <div
                    class="absolute -bottom-24 -right-24 size-72 rounded-full opacity-35 blur-3xl"
                    :class="tone.bloom"
                />
            </div>

            <div class="relative flex min-h-0 flex-1 flex-col">
            <!-- The room on show. This part scrolls, so a long room name or
                 a long last message cannot push the action cards off the
                 bottom of the panel. It scrolls without showing a bar —
                 the bar drew a grey track down the edge of the panel. -->
            <div class="scroll-hidden min-h-0 flex-1 overflow-y-auto p-6 pb-4 sm:p-8 sm:pb-5">
                <template v-if="room">
                    <div class="flex items-start gap-4">
                        <UserAvatar
                            :url="room.avatar_url"
                            :initials="room.initials"
                            :name="room.name"
                            size="lg"
                            :tone="tone"
                        />

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-bold leading-tight text-ink">
                                    {{ room.name }}
                                </h2>

                                <span
                                    class="pill"
                                    :class="[tone.soft, tone.accent, tone.ring]"
                                >
                                    {{ typeLabel(room.type) }}
                                </span>
                            </div>

                            <p class="mt-1 text-sm text-ink-muted">
                                {{ roomMeta(room) }}
                            </p>
                        </div>
                    </div>

                    <!-- The last message, in full. -->
                    <div class="mt-5 rounded-xl bg-surface-card/90 p-4 shadow-raised backdrop-blur">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-faint">
                            Last message
                        </p>

                        <p class="mt-1.5 text-sm leading-relaxed text-ink">
                            {{ preview(room) }}
                        </p>

                        <p class="mt-2 text-xs text-ink-faint">
                            {{ timeAgo(room.last_message_at) }}
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <Link
                                :href="route('chat.show', room.id)"
                                class="btn-primary px-3"
                            >
                                Open the conversation
                            </Link>

                            <Link
                                v-if="room.tour_slug"
                                :href="route('tours.show', room.tour_slug)"
                                class="btn-secondary px-3"
                            >
                                See the trip
                            </Link>
                        </div>
                    </div>

                    <!-- The trip behind the room. A group chat is really a
                         trip's conversation, so the panel says where the
                         group is going. -->
                    <div
                        v-if="room.tour_slug"
                        class="mt-4 rounded-xl bg-surface-card/70 p-4 backdrop-blur"
                    >
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-faint">
                            The trip
                        </p>

                        <p class="mt-1.5 text-sm font-semibold text-ink">
                            {{ room.tour_title }}
                        </p>

                        <p
                            v-if="room.tour_destination"
                            class="mt-0.5 text-sm text-ink-muted"
                        >
                            {{ room.tour_destination }}
                        </p>

                        <p
                            v-if="room.tour_dates"
                            class="mt-1 text-xs text-ink-faint"
                        >
                            {{ room.tour_dates }}
                        </p>
                    </div>
                </template>

                <!-- Nothing picked yet. -->
                <template v-else>
                    <p class="text-xs font-semibold uppercase tracking-widest text-ink-muted">
                        {{ userName ? `Hello, ${userName.split(' ')[0]}` : 'Your inbox' }}
                    </p>

                    <h2 class="mt-2 text-xl font-bold leading-tight text-ink">
                        Pick a conversation
                    </h2>

                    <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                        Choose a room on the left to see what is being talked about.
                    </p>
                </template>
            </div>

            <!-- Every room on the page, as a strip of chips. It shows the
                 shape of the inbox without reading the list, and it is one
                 row, so it costs the panel almost nothing.

                 A row of coloured initials was unreadable — three letters
                 do not fit in a circle — so each chip carries the room's
                 name with a coloured dot beside it, and the room being
                 previewed is the one that is picked out. -->
            <div
                v-if="rooms.length > 1"
                class="shrink-0 px-6 pb-4 sm:px-8"
            >
                <div class="flex items-baseline justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-widest text-ink-muted">
                        Conversations
                    </p>

                    <p class="text-xs text-ink-faint">
                        {{ rooms.length }} rooms
                        <span
                            v-if="unreadTotal > 0"
                            class="text-brand-700"
                        >
                            · {{ unreadTotal }} unread
                        </span>
                    </p>
                </div>

                <div class="scroll-hidden mt-2.5 flex gap-1.5 overflow-x-auto pb-1">
                    <Link
                        v-for="other in rooms"
                        :key="other.id"
                        :href="route('chat.show', other.id)"
                        class="flex min-h-[2rem] max-w-[11rem] shrink-0 items-center gap-1.5 rounded-full py-1 pl-1.5 pr-2.5 text-xs font-medium transition-colors"
                        :class="other.id === room?.id
                            ? 'bg-surface-card text-ink shadow-card ring-1 ring-line'
                            : 'bg-surface-card/60 text-ink-muted hover:bg-surface-card hover:text-ink'"
                        :title="other.name"
                    >
                        <span
                            class="size-2 shrink-0 rounded-full"
                            :class="conversationColor(other).bg"
                            aria-hidden="true"
                        />

                        <span class="truncate">{{ other.name }}</span>
                    </Link>
                </div>
            </div>

            <!-- The two things a traveller does next. They sit outside
                 the scrolling area so they are always there. -->
            <div class="shrink-0 space-y-2 p-6 pt-4 sm:p-8 sm:pt-4">
                <div class="mb-2 h-px bg-ink/10" aria-hidden="true" />

                <Link
                    :href="route('tours.index')"
                    class="flex min-h-[3rem] items-center gap-3 rounded-xl bg-surface-card/70 px-4 py-3 backdrop-blur transition-colors hover:bg-surface-card"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                        :class="tone.soft"
                    >
                        <svg
                            class="size-4"
                            :class="tone.accent"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                            />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                            />
                        </svg>
                    </span>

                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-ink">Find a trip</span>
                        <span class="block text-xs text-ink-muted">Join one and its group chat opens here</span>
                    </span>
                </Link>

                <Link
                    :href="route('tours.create')"
                    class="flex min-h-[3rem] items-center gap-3 rounded-xl bg-surface-card/70 px-4 py-3 backdrop-blur transition-colors hover:bg-surface-card"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                        :class="tone.soft"
                    >
                        <svg
                            class="size-4"
                            :class="tone.accent"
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
                    </span>

                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-ink">Plan a trip</span>
                        <span class="block text-xs text-ink-muted">Start a group and invite people in</span>
                    </span>
                </Link>
            </div>
            </div>
    </aside>
</template>
