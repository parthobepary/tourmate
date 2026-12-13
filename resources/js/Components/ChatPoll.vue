<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * A poll on a chat message — "who is bringing the tent?".
 *
 * The claim is first-write-wins: the server refuses a second claim on an
 * option somebody else already holds.
 */
const props = defineProps({
    // The message the poll is on.
    messageId: { type: [Number, String], required: true },
    // The poll itself.
    poll: { type: Object, required: true },
    // The conversation the message is in.
    conversationId: { type: [Number, String], required: true },
    // The reader's own user id, so they can see what they hold.
    currentUserId: { type: [Number, String], default: null },
});

const emit = defineEmits(['claimed']);

const claiming = ref(null);

const options = computed(() => props.poll?.options ?? []);

const claimedCount = computed(() => options.value.filter((option) => option.claimed_by).length);

function isMine(option) {
    return option.claimed_by !== null
        && option.claimed_by !== undefined
        && String(option.claimed_by) === String(props.currentUserId);
}

function claim(option) {
    if (claiming.value !== null) {
        return;
    }

    claiming.value = option.id;

    router.patch(
        route('chat.polls.claim', [props.conversationId, props.messageId]),
        { option_id: option.id },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                emit('claimed', {
                    message_id: props.messageId,
                    poll: page.props?.poll ?? null,
                });
            },
            onFinish: () => {
                claiming.value = null;
            },
        },
    );
}
</script>

<template>
    <div class="mt-2 border-t border-current/10 pt-2">
        <p class="text-sm font-semibold">
            {{ poll.question }}
        </p>

        <ul class="mt-2 space-y-1.5">
            <li
                v-for="option in options"
                :key="option.id"
            >
                <button
                    type="button"
                    :disabled="claiming !== null"
                    class="flex w-full items-center justify-between gap-2 rounded-lg border px-3 py-2 text-left text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-60"
                    :class="isMine(option)
                        ? 'border-brand-300 bg-brand-50 text-brand-900'
                        : 'border-current/15 bg-surface-card text-ink hover:bg-surface-sunken'"
                    @click="claim(option)"
                >
                    <span class="min-w-0 flex-1 break-words">
                        {{ option.label }}
                    </span>

                    <span
                        v-if="isMine(option)"
                        class="shrink-0 text-xs font-medium text-brand-700"
                    >
                        {{ claiming === option.id ? 'Claiming…' : 'Yours' }}
                    </span>
                </button>
            </li>
        </ul>

        <p class="mt-1.5 text-[10px] opacity-70">
            {{ claimedCount }} of {{ options.length }} claimed
        </p>
    </div>
</template>
