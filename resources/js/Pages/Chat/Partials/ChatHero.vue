<script setup>
import { conversationColor } from '@/Composables/avatarColors';
import { roomMeta } from '@/Composables/conversationStatus';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // The room the traveller is looking at.
    room: {
        type: Object,
        default: null,
    },
    // How many rooms the traveller has, and how many are unread.
    roomCount: {
        type: Number,
        default: 0,
    },
    unreadTotal: {
        type: Number,
        default: 0,
    },
    // The traveller's own name, for the greeting.
    userName: {
        type: String,
        default: '',
    },
    // Every room on the page. The panel shows them as a colour index, so
    // the traveller can see the shape of their inbox at a glance.
    rooms: {
        type: Array,
        default: () => [],
    },
});

/**
 * The colours of the room on show. The panel and the list row share them,
 * so the page reads as one thing.
 */
const tone = computed(() => conversationColor(props.room));

/**
 * The gradient behind the hero. It is built from the room's own colour,
 * so the panel changes with the room the traveller is reading.
 *
 * The stops are `from` → `via` → `to`, in that order. The wash is the
 * room's pale tint, and the blooms on top of it are the vivid colour, so
 * the panel reads as coloured light rather than as a gradient band.
 */
const gradient = computed(() => `bg-gradient-to-br ${tone.value.wash}`);
</script>

<template>
    <!-- The panel is sticky, so it has to be no taller than the space
         the page header leaves it. The nav and the header together take
         about eleven rem, so the panel fills what is left. -->
    <aside
        class="relative overflow-hidden border-b border-line lg:sticky lg:top-0 lg:h-[calc(100vh-11rem)] lg:border-b-0 lg:border-l"
    >
        <!-- The coloured wash behind the panel. Two radial blooms over a
             flat tint, so it reads as light rather than as a gradient
             band. -->
        <div
            class="absolute inset-0 overflow-hidden"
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

        <!-- The panel's own column. The middle part scrolls, so the two
             action cards at the bottom never get pushed off the screen. -->
        <div
            class="relative flex h-full min-h-0 flex-col"
        >
            <div
                class="flex min-h-0 flex-1 flex-col gap-5 p-6 pb-2 sm:p-8 sm:pb-2"
            >
                <!-- A greeting, so the panel says something. -->
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-ink-muted">
                        {{ userName ? `Hello, ${userName.split(' ')[0]}` : 'Your inbox' }}
                    </p>

                    <h2 class="mt-2 text-2xl font-bold leading-tight text-ink">
                        {{ room ? room.name : 'Every trip you are part of' }}
                    </h2>

                    <p class="mt-2 max-w-sm text-sm leading-relaxed text-ink-muted">
                        {{ room ? roomMeta(room) : 'Group chats and direct messages, all in one place.' }}
                    </p>
                </div>

                <!-- The two numbers, on coloured tiles. -->
                <div class="flex flex-wrap gap-3">
                    <div class="rounded-xl bg-surface-card/80 px-4 py-3 shadow-card backdrop-blur">
                        <p class="text-2xl font-bold text-ink">{{ roomCount }}</p>
                        <p class="text-xs font-medium text-ink-muted">
                            {{ roomCount === 1 ? 'conversation' : 'conversations' }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl px-4 py-3 shadow-card backdrop-blur"
                        :class="unreadTotal > 0 ? 'bg-brand-600' : 'bg-surface-card/80'"
                    >
                        <p
                            class="text-2xl font-bold"
                            :class="unreadTotal > 0 ? 'text-white' : 'text-ink'"
                        >
                            {{ unreadTotal }}
                        </p>
                        <p
                            class="text-xs font-medium"
                            :class="unreadTotal > 0 ? 'text-brand-100' : 'text-ink-muted'"
                        >
                            {{ unreadTotal === 1 ? 'unread message' : 'unread messages' }}
                        </p>
                    </div>
                </div>

                <!-- The room that is open, or a way into the first one. -->
                <div v-if="room" class="rounded-xl bg-surface-card/90 p-4 shadow-raised backdrop-blur">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-faint">
                        Last message
                    </p>

                    <p class="mt-1.5 text-sm leading-relaxed text-ink">
                        {{ room.last_message || 'Nothing here yet — say hello.' }}
                    </p>

                    <Link
                        :href="route('chat.show', room.id)"
                        class="mt-3 inline-flex min-h-[2.5rem] items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800"
                    >
                        Open the conversation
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
                                d="M9 5l7 7-7 7"
                            />
                        </svg>
                    </Link>
                </div>

                <div
                    v-else
                    class="rounded-xl bg-surface-card/90 p-4 shadow-raised backdrop-blur"
                >
                    <p class="text-sm font-medium text-ink">
                        Nothing open yet
                    </p>

                    <p class="mt-1 text-sm text-ink-muted">
                        Pick a conversation on the left and it opens here.
                    </p>
                </div>

                <!-- The trip link, when the room belongs to a trip. -->
                <Link
                    v-if="room && room.tour_slug"
                    :href="route('tours.show', room.tour_slug)"
                    class="inline-flex min-h-[2.75rem] w-fit items-center gap-2 rounded-lg bg-surface-card/90 px-4 text-sm font-semibold text-ink shadow-card backdrop-blur transition-colors hover:bg-surface-card"
                >
                    <svg
                        class="size-4 text-brand-600"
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

                    See the trip
                </Link>

                <!-- Every room on the page, as a strip of coloured dots. It
                     shows the shape of the inbox without reading the list,
                     and it is one row, so it costs the panel almost nothing. -->
                <div v-if="rooms.length > 1">
                    <p class="text-xs font-semibold uppercase tracking-widest text-ink-muted">
                        All {{ rooms.length }} conversations
                    </p>

                    <div class="mt-2.5 flex gap-1.5 overflow-x-auto pb-1 [scrollbar-width:none]">
                        <span
                            v-for="other in rooms"
                            :key="other.id"
                            class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full text-[10px] font-bold leading-none tracking-tight text-white shadow-card"
                            :class="conversationColor(other).bg"
                            :title="other.name"
                        >
                            {{ other.initials }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- The panel is tall, so the space below the room is used
                 for the two things a traveller actually does next. They
                 sit outside the scrolling area so they are always there. -->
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
