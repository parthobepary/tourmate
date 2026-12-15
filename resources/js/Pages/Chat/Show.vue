<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import ChatPoll from '@/Components/ChatPoll.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useConversation } from '@/Composables/useConversation';
import { useChatPhotos } from '@/Composables/useChatPhotos';
import { avatarColor } from '@/Composables/avatarColors';
import { CONVERSATION_GROUP } from '@/Composables/conversationStatus';
import { formatTime } from '@/Composables/useTimeFormatting';

const props = defineProps({
    conversation: {
        type: Object,
        required: true,
    },
    messages: {
        type: Array,
        default: () => [],
    },
    members: {
        type: Array,
        default: () => [],
    },
    can_manage: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const body = ref('');
const sending = ref(false);
const scroller = ref(null);
const showMembers = ref(false);
const renaming = ref(false);
const newName = ref(props.conversation.name);

// The photos waiting to be posted.
const {
    fileInput,
    items: photoItems,
    pick: pickPhotos,
    remove: removePhoto,
    clear: clearPhotos,
    take: takePhotos,
    restore: restorePhotos,
} = useChatPhotos(6);

/**
 * Release the blob URLs held by the pending messages.
 *
 * A pending message shows the photo it is carrying until the server
 * confirms the post, so the URLs are revoked only once it is dropped.
 */
function revokePendingPhotos() {
    pending.value.forEach((message) => {
        (message.attachments ?? []).forEach((attachment) => {
            if (attachment.url?.startsWith('blob:')) {
                URL.revokeObjectURL(attachment.url);
            }
        });
    });
}

// The poll waiting to be posted.
const showPoll = ref(false);
const pollQuestion = ref('');
const pollOptions = ref(['', '']);

/**
 * The poll, when there is one worth posting.
 *
 * A poll needs a question and at least two options, so a half-filled
 * poll is not sent.
 */
function buildPoll() {
    const question = pollQuestion.value.trim();

    if (! showPoll.value || question === '') {
        return null;
    }

    const options = pollOptions.value
        .map((label) => label.trim())
        .filter((label) => label !== '');

    if (options.length < 2) {
        return null;
    }

    return {
        question,
        options: options.map((label, index) => ({ id: index + 1, label, claimed_by: null })),
    };
}

function addPollOption() {
    if (pollOptions.value.length < 8) {
        pollOptions.value = [...pollOptions.value, ''];
    }
}

function removePollOption(index) {
    pollOptions.value = pollOptions.value.filter((_, position) => position !== index);
}

// Whether there is anything worth sending.
const canSend = computed(() => (
    body.value.trim() !== ''
    || photoItems.value.length > 0
    || buildPoll() !== null
));

// The live list starts as the server's copy and grows as messages arrive.
const liveMessages = ref([...props.messages]);
// Messages sent but not yet confirmed by the server.
const pending = ref([]);
const typingUsers = ref([]);
let typingTimer = null;

// How many messages to keep. A long-lived tab should not grow forever.
const MESSAGE_LIMIT = 500;

const allMessages = computed(() => [...liveMessages.value, ...pending.value]);

function isMine(message) {
    return message.sender && message.sender.id === currentUserId.value;
}

function scrollToBottom() {
    nextTick(() => {
        if (scroller.value) {
            scroller.value.scrollTop = scroller.value.scrollHeight;
        }
    });
}

/**
 * Whether the reader is already at the bottom. If they have scrolled up
 * to read something, a new message must not yank the view down.
 */
function isAtBottom() {
    if (! scroller.value) {
        return true;
    }

    const { scrollTop, scrollHeight, clientHeight } = scroller.value;

    return scrollHeight - scrollTop - clientHeight < 60;
}

/**
 * Add messages we do not already hold. A message can arrive twice: once
 * over the websocket and again in a page reload, so they are matched on id
 * rather than appended blindly.
 */
function appendMessages(messages) {
    const known = new Set(liveMessages.value.map((message) => message.id));

    const added = messages.filter((message) => ! known.has(message.id));

    if (added.length === 0) {
        return false;
    }

    liveMessages.value = [...liveMessages.value, ...added].slice(-MESSAGE_LIMIT);

    return true;
}

// The server's copy can be replaced wholesale by a page load, but a
// partial refetch after a reconnect sends only the messages that were
// missed. Merging covers both.
watch(
    () => props.messages,
    (messages) => {
        if (appendMessages(messages)) {
            scrollToBottom();
        }
    },
);

onMounted(scrollToBottom);

/**
 * After a dropped connection the browser may have missed messages. Ask
 * the server for the ones newer than the last one held.
 */
function catchUp() {
    const lastId = liveMessages.value.reduce(
        (highest, message) => Math.max(highest, Number(message.id) || 0),
        0,
    );

    if (! lastId) {
        return;
    }

    router.get(
        route('chat.show', props.conversation.id),
        { since: lastId },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['messages'],
            onSuccess: (page) => {
                if (appendMessages(page.props.messages ?? [])) {
                    scrollToBottom();
                }
            },
        },
    );
}

let stopWatchingConnection = null;

onMounted(() => {
    if (! window.Echo?.connector?.onConnectionChange) {
        return;
    }

    stopWatchingConnection = window.Echo.connector.onConnectionChange((status) => {
        if (status === 'connected') {
            catchUp();
        }
    });
});

onBeforeUnmount(() => {
    if (stopWatchingConnection) {
        stopWatchingConnection();
        stopWatchingConnection = null;
    }

    clearTimeout(typingTimer);

    // The composable revokes the photos in the composer; the pending
    // messages hold their own copies of the blob URLs.
    revokePendingPhotos();
});

/**
 * Replace a message's poll with the one somebody else just claimed.
 *
 * The message itself is untouched — only the poll moves.
 */
function applyPollClaim({ message_id, poll }) {
    if (! poll) {
        return;
    }

    liveMessages.value = liveMessages.value.map((message) => (
        String(message.id) === String(message_id)
            ? { ...message, meta: { ...(message.meta ?? {}), poll } }
            : message
    ));
}

const { whisper } = useConversation(
    props.conversation.id,
    (message) => {
        const wasAtBottom = isAtBottom();

        if (appendMessages([message]) && wasAtBottom) {
            scrollToBottom();
        }
    },
    (payload) => {
        if (payload.user.id === currentUserId.value) {
            return;
        }

        typingUsers.value = [...typingUsers.value, payload.user];

        clearTimeout(typingTimer);
        typingTimer = setTimeout(() => {
            typingUsers.value = [];
        }, 3000);
    },
    applyPollClaim,
);

function send() {
    const text = body.value.trim();
    // The photos move out of the composer and into the pending message,
    // which takes over the blob URLs. Whoever shows a URL last revokes it.
    const photos = takePhotos();
    const poll = buildPoll();

    if ((! text && photos.length === 0 && ! poll) || sending.value) {
        // Nothing was sent, so the photos go back in the composer.
        restorePhotos(photos);
        return;
    }

    sending.value = true;

    // The message shows up straight away. It is marked as pending until
    // the server confirms it.
    pending.value = [
        ...pending.value,
        {
            id: `pending-${pending.value.length}-${Date.now()}`,
            body: text,
            type: 'text',
            created_at: new Date().toISOString(),
            pending: true,
            attachments: photos.map((item) => ({
                id: `pending-${item.url}`,
                url: item.url,
            })),
            meta: poll ? { poll: { question: poll.question, options: poll.options } } : null,
            sender: {
                id: currentUserId.value,
                name: page.props.auth?.user?.name,
                initials: page.props.auth?.user?.initials,
                avatar_url: page.props.auth?.user?.avatar_url,
            },
        },
    ];

    body.value = '';
    pollQuestion.value = '';
    pollOptions.value = ['', ''];
    showPoll.value = false;
    scrollToBottom();

    router.post(
        route('chat.messages.store', props.conversation.id),
        {
            body: text,
            attachments: photos.map((item) => item.file),
            poll_question: poll?.question ?? null,
            poll_options: poll?.options.map((option) => option.label) ?? null,
        },
        {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                // The server has its own copy of the photo now, so the
                // blob URLs are no longer needed.
                revokePendingPhotos();
                pending.value = [];
                sending.value = false;
                scrollToBottom();
            },
            onError: () => {
                // The message did not save. Put it back so it is not lost.
                // The photos go back into the composer, which takes the
                // blob URLs back with them.
                restorePhotos(photos);
                pending.value = [];
                sending.value = false;
                body.value = text;
            },
        },
    );
}

let typingSentAt = 0;

function onInput() {
    const now = Date.now();

    // One typing notice every couple of seconds is enough.
    if (now - typingSentAt < 2000) {
        return;
    }

    typingSentAt = now;

    whisper('typing', {
        conversation_id: props.conversation.id,
        user: {
            id: currentUserId.value,
            name: page.props.auth?.user?.name,
        },
    });
}

// Which management action is in flight, so its button can say so and the
// others stay out of the way until the server has answered.
const managing = ref(null);

function toggleMute() {
    if (managing.value !== null) {
        return;
    }

    managing.value = 'mute';

    router.post(
        route('chat.mute', props.conversation.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                managing.value = null;
            },
        },
    );
}

function rename() {
    if (managing.value !== null) {
        return;
    }

    managing.value = 'rename';

    router.patch(
        route('chat.rename', props.conversation.id),
        { name: newName.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                renaming.value = false;
            },
            onFinish: () => {
                managing.value = null;
            },
        },
    );
}

function removeMember(member) {
    if (managing.value !== null) {
        return;
    }

    managing.value = `member-${member.id}`;

    router.delete(
        route('chat.members.remove', [props.conversation.id, member.id]),
        {
            preserveScroll: true,
            onFinish: () => {
                managing.value = null;
            },
        },
    );
}

function leave() {
    if (managing.value !== null) {
        return;
    }

    managing.value = 'leave';

    router.delete(
        route('chat.members.remove', [props.conversation.id, currentUserId.value]),
        {
            preserveScroll: true,
            onFinish: () => {
                managing.value = null;
            },
        },
    );
}

</script>

<template>
    <Head :title="conversation.name" />

    <AuthenticatedLayout
        full-height
        header-width="max-w-4xl"
    >
        <template #header>
            <!-- The heading sits on the same column as the messages
                 below it. On a phone it is the top bar: the way back, who
                 the room is with, and the room's own buttons. -->
            <div class="flex items-center gap-2">
                <Link
                    :href="route('chat.index')"
                    class="-ml-2 flex size-10 shrink-0 items-center justify-center rounded-full text-brand-600 hover:bg-surface-sunken"
                    aria-label="Back to chats"
                >
                    <AppIcon name="back" />
                </Link>

                <UserAvatar
                    :url="conversation.avatar_url"
                    :initials="conversation.initials ?? conversation.name?.slice(0, 2)"
                    :name="conversation.name"
                    :tone="avatarColor(conversation.id)"
                />

                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-[17px] font-semibold leading-tight text-ink">
                        {{ conversation.name }}
                    </h1>

                    <p class="truncate text-[13px] text-ink-muted">
                        <template v-if="conversation.type === CONVERSATION_GROUP">
                            {{ members.length }} in this group
                        </template>

                        <template v-else>
                            Private conversation
                        </template>
                    </p>
                </div>

                <button
                    type="button"
                    :disabled="managing !== null"
                    class="btn-ghost shrink-0 px-2 sm:px-3"
                    @click="toggleMute"
                >
                    {{ managing === 'mute' ? 'Saving…' : (conversation.muted ? 'Unmute' : 'Mute') }}
                </button>

                <button
                    type="button"
                    class="flex size-10 shrink-0 items-center justify-center rounded-full text-brand-600 hover:bg-surface-sunken"
                    :class="showMembers ? 'bg-brand-50' : ''"
                    :aria-expanded="showMembers"
                    aria-label="Members"
                    title="Members"
                    @click="showMembers = ! showMembers"
                >
                    <AppIcon name="people" />
                </button>
            </div>
        </template>

        <!-- On a phone the room fills the screen: the messages take the
             space that is left and the composer stays within reach of a
             thumb. On a desktop it sits in the page like everything else. -->
        <div class="flex h-full min-h-0 flex-1 flex-col md:py-4">
            <div class="mx-auto flex w-full max-w-4xl min-h-0 flex-1 flex-col px-0 md:px-4 lg:px-6">
                <!-- The member list, tucked above the messages. -->
                <div
                    v-if="showMembers"
                    class="max-h-64 shrink-0 overflow-y-auto border-b border-line bg-surface-card p-4 md:mb-3 md:rounded-card md:border-0 md:shadow-card"
                >
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-medium text-ink">
                            Members
                        </h3>

                        <div class="flex items-center gap-2">
                            <template v-if="can_manage && conversation.type === CONVERSATION_GROUP">
                                <button
                                    type="button"
                                    class="inline-flex min-h-[2rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                                    @click="renaming = ! renaming"
                                >
                                    Rename group
                                </button>
                            </template>

                            <template v-if="conversation.type === CONVERSATION_GROUP">
                                <button
                                    type="button"
                                    :disabled="managing !== null"
                                    class="inline-flex min-h-[2rem] items-center text-sm font-medium text-danger-600 hover:text-danger-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    @click="leave"
                                >
                                    {{ managing === 'leave' ? 'Leaving…' : 'Leave group' }}
                                </button>
                            </template>
                        </div>
                    </div>

                    <form
                        v-if="renaming"
                        class="mt-3 flex gap-2"
                        @submit.prevent="rename"
                    >
                        <input
                            v-model="newName"
                            type="text"
                            maxlength="120"
                            class="input flex-1 py-2"
                        >

                        <button
                            type="submit"
                            :disabled="managing !== null"
                            class="btn-primary px-3 py-2"
                        >
                            {{ managing === 'rename' ? 'Saving…' : 'Save' }}
                        </button>
                    </form>

                    <ul class="mt-3 divide-y divide-line">
                        <li
                            v-for="member in members"
                            :key="member.id"
                            class="flex items-center gap-3 py-2"
                        >
                            <UserAvatar
                                :url="member.avatar_url"
                                :initials="member.initials"
                                :name="member.name"
                                size="sm"
                            />

                            <span class="flex-1 text-sm text-ink">
                                {{ member.name }}
                                <span
                                    v-if="member.role === 'owner'"
                                    class="text-xs text-ink-muted"
                                >
                                    (planner)
                                </span>
                            </span>

                            <button
                                v-if="can_manage && member.role !== 'owner'"
                                type="button"
                                :disabled="managing !== null"
                                class="inline-flex min-h-[2rem] items-center text-sm font-medium text-danger-600 hover:text-danger-700 disabled:cursor-not-allowed disabled:opacity-50"
                                @click="removeMember(member)"
                            >
                                {{ managing === `member-${member.id}` ? 'Removing…' : 'Remove' }}
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- The messages. The scroller takes what is left after
                     the composer, so opening the poll panel shrinks the
                     messages rather than pushing the composer off the
                     screen. -->
                <div
                    ref="scroller"
                    class="min-h-0 flex-1 overflow-y-auto overscroll-contain bg-surface-card p-3 sm:p-4 md:rounded-t-card md:shadow-card"
                >
                    <div
                        v-if="allMessages.length === 0"
                        class="flex h-full items-center justify-center"
                    >
                        <p class="text-sm text-ink-muted">
                            No messages yet. Say hello.
                        </p>
                    </div>

                    <ul v-else class="space-y-1.5">
                        <li
                            v-for="message in allMessages"
                            :key="message.id"
                            class="flex"
                            :class="message.type === 'system'
                                ? 'justify-center'
                                : (isMine(message) ? 'justify-end' : 'justify-start')"
                        >
                            <!-- A system message sits in the middle. -->
                            <p
                                v-if="message.type === 'system'"
                                class="rounded-full bg-surface-sunken px-3 py-1 text-center text-xs text-ink-muted"
                            >
                                {{ message.body }}
                            </p>

                            <!-- A plain text bubble. -->
                            <div
                                v-else-if="! message.attachments?.length && ! message.meta?.poll"
                                class="max-w-[75%] rounded-[1.15rem] px-3 py-2"
                                :class="isMine(message)
                                    ? 'bg-brand-600 text-white'
                                    : 'bg-line text-ink'"
                            >
                                <p
                                    v-if="! isMine(message) && conversation.type === CONVERSATION_GROUP"
                                    class="mb-0.5 text-xs font-medium opacity-70"
                                >
                                    {{ message.sender?.name }}
                                </p>

                                <p class="whitespace-pre-line break-words text-[15px] leading-5">
                                    {{ message.body }}
                                </p>

                                <p
                                    class="mt-0.5 text-right text-[10px] opacity-60"
                                >
                                    {{ formatTime(message.created_at) }}
                                    <span v-if="message.pending"> · sending</span>
                                </p>
                            </div>

                            <!-- A post: the photos bleed to the edges and the
                                 text is padded inside, the way a social
                                 post reads. -->
                            <div
                                v-else
                                class="max-w-[85%] overflow-hidden rounded-2xl border border-line bg-surface-card shadow-card"
                            >
                                <div
                                    v-if="message.attachments?.length"
                                    class="grid grid-cols-2 gap-0.5"
                                >
                                    <img
                                        v-for="(photo, index) in message.attachments"
                                        :key="photo.id"
                                        :src="photo.url"
                                        alt=""
                                        class="aspect-square w-full bg-surface-sunken object-cover"
                                        :class="index === 0 && message.attachments.length % 2 === 1 ? 'col-span-2' : ''"
                                        loading="lazy"
                                    >
                                </div>

                                <div class="p-3">
                                    <p
                                        v-if="! isMine(message) && conversation.type === CONVERSATION_GROUP"
                                        class="mb-0.5 text-xs font-medium text-ink-muted"
                                    >
                                        {{ message.sender?.name }}
                                    </p>

                                    <p
                                        v-if="message.body"
                                        class="whitespace-pre-line break-words text-sm text-ink"
                                    >
                                        {{ message.body }}
                                    </p>

                                    <ChatPoll
                                        v-if="message.meta?.poll"
                                        :message-id="message.id"
                                        :poll="message.meta.poll"
                                        :conversation-id="conversation.id"
                                        :current-user-id="currentUserId"
                                        @claimed="applyPollClaim"
                                    />

                                    <p class="mt-1 text-right text-[10px] text-ink-faint">
                                        {{ formatTime(message.created_at) }}
                                        <span v-if="message.pending"> · sending</span>
                                    </p>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <!-- Somebody is typing. -->
                    <p
                        v-if="typingUsers.length > 0"
                        class="mt-3 text-xs text-ink-muted"
                    >
                        {{ typingUsers.map((user) => user.name).join(', ') }}
                        {{ typingUsers.length === 1 ? 'is' : 'are' }} typing…
                    </p>
                </div>

                <!-- The composer. -->
                <form
                    class="flex shrink-0 flex-col gap-2 bg-surface-card px-2 pb-[calc(0.5rem+env(safe-area-inset-bottom,0px))] pt-2 md:rounded-b-card md:px-3 md:shadow-card"
                    @submit.prevent="send"
                >
                    <!-- The photos waiting to be posted. One row that
                         scrolls sideways, so it never pushes the composer
                         off the screen. -->
                    <div
                        v-if="photoItems.length > 0"
                        class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none]"
                    >
                        <div
                            v-for="(item, index) in photoItems"
                            :key="item.url"
                            class="relative shrink-0"
                        >
                            <img
                                :src="item.url"
                                alt=""
                                class="size-14 rounded-lg bg-surface-sunken object-cover"
                            >

                            <button
                                type="button"
                                class="absolute -right-1.5 -top-1.5 flex size-5 items-center justify-center rounded-full bg-ink text-[10px] leading-none text-white"
                                :aria-label="`Remove photo ${index + 1}`"
                                @click="removePhoto(index)"
                            >
                                ×
                            </button>
                        </div>
                    </div>

                    <!-- The poll being written. It is capped and scrolls
                         inside itself, so a long poll never pushes the
                         message box off the screen. -->
                    <div
                        v-if="showPoll"
                        class="max-h-[14rem] overflow-y-auto rounded-card border border-line bg-surface-card p-3"
                    >
                        <input
                            v-model="pollQuestion"
                            type="text"
                            maxlength="200"
                            placeholder="Ask a question…"
                            class="input w-full"
                        >

                        <div class="mt-2 space-y-2">
                            <div
                                v-for="(option, index) in pollOptions"
                                :key="index"
                                class="flex items-center gap-2"
                            >
                                <input
                                    v-model="pollOptions[index]"
                                    type="text"
                                    maxlength="120"
                                    placeholder="Option"
                                    class="input flex-1"
                                >

                                <button
                                    v-if="pollOptions.length > 2"
                                    type="button"
                                    class="inline-flex min-h-[2rem] shrink-0 items-center text-xs font-medium text-danger-600 hover:text-danger-700"
                                    @click="removePollOption(index)"
                                >
                                    Remove
                                </button>
                            </div>
                        </div>

                        <div class="mt-2 flex items-center gap-3">
                            <button
                                v-if="pollOptions.length < 8"
                                type="button"
                                class="inline-flex min-h-[2rem] items-center text-xs font-medium text-brand-700 hover:text-brand-800"
                                @click="addPollOption"
                            >
                                Add option
                            </button>

                            <button
                                type="button"
                                class="inline-flex min-h-[2rem] items-center text-xs font-medium text-ink-muted hover:text-ink"
                                @click="showPoll = false"
                            >
                                Cancel
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            ref="fileInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            class="hidden"
                            @change="pickPhotos"
                        >

                        <button
                            type="button"
                            class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-brand-600 transition-colors hover:bg-surface-sunken"
                            :disabled="photoItems.length >= 6"
                            aria-label="Add photos"
                            @click="fileInput?.click()"
                        >
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </button>

                        <button
                            type="button"
                            class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-brand-600 transition-colors hover:bg-surface-sunken"
                            :aria-pressed="showPoll"
                            aria-label="Add a poll"
                            @click="showPoll = ! showPoll"
                        >
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </button>

                        <input
                            v-model="body"
                            type="text"
                            maxlength="2000"
                            placeholder="Write a message…"
                            class="h-10 min-w-0 flex-1 rounded-full border-0 bg-surface-sunken px-4 text-base text-ink placeholder:text-ink-muted focus:outline-none focus:ring-2 focus:ring-brand-500 sm:text-[15px]"
                            aria-label="Message"
                            @input="onInput"
                        >

                        <button
                            type="submit"
                            :disabled="sending || ! canSend"
                            class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-brand-600 transition-colors hover:bg-surface-sunken disabled:text-ink-faint"
                            :aria-label="sending ? 'Sending' : 'Send'"
                        >
                            <AppIcon name="send" />
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
