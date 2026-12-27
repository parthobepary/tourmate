<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { timeAgo } from '@/Composables/useTimeAgo';
import { computed, ref } from 'vue';

/**
 * One comment, and the replies to it.
 */
const props = defineProps({
    comment: {
        type: Object,
        required: true,
    },
    postId: {
        type: Number,
        required: true,
    },
    canComment: {
        type: Boolean,
        default: false,
    },
});

const replying = ref(false);

const form = useForm({
    body: '',
    parent_id: props.comment.id,
});

function reply() {
    if (form.processing || ! form.body.trim()) {
        return;
    }

    form.post(route('posts.comments.store', props.postId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('body');
            replying.value = false;
        },
    });
}

const posted = computed(() => timeAgo(props.comment.created_at));
</script>

<template>
    <div>
        <div class="flex items-start gap-2">
            <Link
                :href="route('profile.show', comment.author?.uuid)"
                class="shrink-0"
            >
                <UserAvatar
                    :url="comment.author?.avatar_url"
                    :initials="comment.author?.initials"
                    :name="comment.author?.name"
                    size="sm"
                />
            </Link>

            <div class="min-w-0 flex-1">
                <div class="w-fit max-w-full rounded-2xl bg-surface-sunken px-3 py-2">
                    <Link
                        :href="route('profile.show', comment.author?.uuid)"
                        class="text-[13px] font-semibold text-ink hover:underline"
                    >
                        {{ comment.author?.name }}
                    </Link>

                    <p class="whitespace-pre-line break-words text-[15px] leading-5 text-ink">{{ comment.body }}</p>
                </div>

                <div class="flex items-center gap-3 px-3 text-xs text-ink-muted">
                    <span>{{ posted }}</span>

                    <button
                        v-if="canComment"
                        type="button"
                        class="inline-flex min-h-[1.75rem] items-center font-semibold hover:underline"
                        @click="replying = ! replying"
                    >
                        Reply
                    </button>
                </div>
            </div>
        </div>

        <!-- The replies, and the box to write one. -->
        <div
            v-if="comment.replies?.length || replying"
            class="ml-10 mt-1 space-y-2"
        >
            <div
                v-for="entry in comment.replies"
                :key="entry.id"
                class="flex items-start gap-2"
            >
                <Link
                    :href="route('profile.show', entry.author?.uuid)"
                    class="shrink-0"
                >
                    <UserAvatar
                        class="!size-6 !text-[9px]"
                        :url="entry.author?.avatar_url"
                        :initials="entry.author?.initials"
                        :name="entry.author?.name"
                        size="sm"
                    />
                </Link>

                <div class="min-w-0">
                    <div class="w-fit max-w-full rounded-2xl bg-surface-sunken px-3 py-2">
                        <p class="text-[13px] font-semibold text-ink">{{ entry.author?.name }}</p>
                        <p class="whitespace-pre-line break-words text-[15px] leading-5 text-ink">{{ entry.body }}</p>
                    </div>

                    <p class="px-3 pt-0.5 text-xs text-ink-muted">{{ timeAgo(entry.created_at) }}</p>
                </div>
            </div>

            <form
                v-if="replying"
                @submit.prevent="reply"
            >
                <div class="flex items-end gap-1 rounded-2xl bg-surface-sunken pl-3 pr-1">
                    <textarea
                        :id="`reply-${comment.id}`"
                        v-model="form.body"
                        rows="1"
                        maxlength="2000"
                        class="comment-box"
                        :placeholder="`Reply to ${comment.author?.name}…`"
                        :aria-label="`Reply to ${comment.author?.name}`"
                        @keydown.enter.exact.prevent="reply"
                    />

                    <button
                        type="submit"
                        class="flex size-9 shrink-0 items-center justify-center rounded-full text-brand-600 hover:bg-line disabled:text-ink-faint"
                        aria-label="Send reply"
                        :disabled="form.processing || ! form.body.trim()"
                    >
                        <AppIcon name="send" class="!size-5" />
                    </button>
                </div>

                <p
                    v-if="form.errors.body"
                    class="mt-1 text-sm text-danger-600"
                >
                    {{ form.errors.body }}
                </p>
            </form>
        </div>
    </div>
</template>
