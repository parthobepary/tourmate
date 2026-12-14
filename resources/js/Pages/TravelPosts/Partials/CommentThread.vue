<script setup>
import UserAvatar from '@/Components/UserAvatar.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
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
    form.post(route('posts.comments.store', props.postId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('body');
            replying.value = false;
        },
    });
}

const posted = computed(() => {
    if (! props.comment.created_at) {
        return '';
    }

    return new Date(props.comment.created_at).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
    });
});
</script>

<template>
    <div class="rounded-card border border-line bg-surface-card p-4">
        <div class="flex gap-3">
            <Link
                :href="route('profile.show', comment.author?.id)"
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
                <p class="text-sm font-semibold text-ink">
                    {{ comment.author?.name }}

                    <span class="ml-1 text-xs font-normal text-ink-faint">
                        {{ posted }}
                    </span>
                </p>

                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink">
                    {{ comment.body }}
                </p>

                <div class="mt-1 flex items-center gap-4">
                    <button
                        v-if="canComment"
                        type="button"
                        class="-ml-2 inline-flex min-h-[2rem] items-center rounded-lg px-2 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink"
                        @click="replying = ! replying"
                    >
                        Reply
                    </button>
                </div>

                <!-- The reply box. -->
                <form
                    v-if="replying"
                    class="mt-3"
                    @submit.prevent="reply"
                >
                    <label
                        :for="`reply-${comment.id}`"
                        class="sr-only"
                    >
                        Reply
                    </label>

                    <textarea
                        :id="`reply-${comment.id}`"
                        v-model="form.body"
                        rows="2"
                        maxlength="2000"
                        class="block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink shadow-sm placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                        placeholder="Write a reply…"
                    />

                    <p
                        v-if="form.errors.body"
                        class="mt-1 text-sm text-danger-600"
                    >
                        {{ form.errors.body }}
                    </p>

                    <div class="mt-2 flex justify-end gap-2">
                        <button
                            type="button"
                            class="btn-secondary"
                            @click="replying = false"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            class="btn-primary"
                            :disabled="form.processing"
                        >
                            Reply
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- The replies. -->
        <div
            v-if="comment.replies?.length"
            class="mt-4 space-y-4 border-l-2 border-line pl-4"
        >
            <div
                v-for="reply in comment.replies"
                :key="reply.id"
                class="flex gap-3"
            >
                <Link
                    :href="route('profile.show', reply.author?.id)"
                    class="shrink-0"
                >
                    <UserAvatar
                        :url="reply.author?.avatar_url"
                        :initials="reply.author?.initials"
                        :name="reply.author?.name"
                        size="sm"
                    />
                </Link>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-ink">
                        {{ reply.author?.name }}
                    </p>

                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink">
                        {{ reply.body }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
