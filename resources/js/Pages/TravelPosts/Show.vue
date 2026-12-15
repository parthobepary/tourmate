<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CommentThread from '@/Pages/TravelPosts/Partials/CommentThread.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PostCard from '@/Pages/TravelPosts/Partials/PostCard.vue';
import PublicNav from '@/Components/PublicNav.vue';
import { Head, Link, router, usePage, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    post: {
        type: Object,
        required: true,
    },
    comments: {
        type: Array,
        default: () => [],
    },
    can_edit: {
        type: Boolean,
        default: false,
    },
    can_comment: {
        type: Boolean,
        default: false,
    },
    is_liked: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const form = useForm({
    body: '',
    parent_id: '',
});

/**
 * Write a comment, or a reply to one.
 */
function comment(parentId = '') {
    form.parent_id = parentId;

    form.post(route('posts.comments.store', props.post.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('body', 'parent_id');
        },
    });
}
</script>

<template>
    <Head :title="post.author?.name ?? 'Post'" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Post"
                width="max-w-2xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-2xl space-y-6 page-gutter">
                <PostCard
                    :post="post"
                    :is-liked="is_liked"
                />

                <!-- The author's own actions. -->
                <div
                    v-if="can_edit"
                    class="flex items-center justify-end gap-3"
                >
                    <Link
                        :href="route('posts.edit', post.id)"
                        class="btn-secondary"
                    >
                        Edit
                    </Link>

                    <button
                        type="button"
                        class="btn-secondary text-danger-700"
                        @click="router.delete(route('posts.destroy', post.id), {
                            preserveScroll: true,
                        })"
                    >
                        Delete
                    </button>
                </div>

                <!-- The comments. -->
                <section class="space-y-4">
                    <h2 class="text-lg font-semibold text-ink">
                        {{ comments.length }}
                        {{ comments.length === 1 ? 'comment' : 'comments' }}
                    </h2>

                    <!-- The composer. -->
                    <form
                        v-if="can_comment"
                        class="rounded-card border border-line bg-surface-card p-4"
                        @submit.prevent="comment()"
                    >
                        <label
                            for="body"
                            class="sr-only"
                        >
                            Write a comment
                        </label>

                        <textarea
                            id="body"
                            v-model="form.body"
                            rows="3"
                            maxlength="2000"
                            class="block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink shadow-sm placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            placeholder="Write a comment…"
                        />

                        <p
                            v-if="form.errors.body"
                            class="mt-1 text-sm text-danger-600"
                        >
                            {{ form.errors.body }}
                        </p>

                        <div class="mt-3 flex justify-end">
                            <button
                                type="submit"
                                class="btn-primary"
                                :disabled="form.processing"
                            >
                                Comment
                            </button>
                        </div>
                    </form>

                    <p
                        v-else-if="! isLoggedIn"
                        class="rounded-card border border-line bg-surface-card p-4 text-sm text-ink-muted"
                    >
                        <Link
                            :href="route('login')"
                            class="font-medium text-brand-700 hover:underline"
                        >
                            Sign in
                        </Link>
                        to join the conversation.
                    </p>

                    <CommentThread
                        v-for="comment in comments"
                        :key="comment.id"
                        :comment="comment"
                        :post-id="post.id"
                        :can-comment="can_comment"
                    />

                    <p
                        v-if="comments.length === 0"
                        class="rounded-card border border-line bg-surface-card p-6 text-center text-sm text-ink-muted"
                    >
                        No comments yet.
                    </p>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-2xl space-y-6 page-gutter">
                <PostCard
                    :post="post"
                    :is-liked="is_liked"
                />

                <section class="space-y-4">
                    <h2 class="text-lg font-semibold text-ink">
                        {{ comments.length }}
                        {{ comments.length === 1 ? 'comment' : 'comments' }}
                    </h2>

                    <CommentThread
                        v-for="comment in comments"
                        :key="comment.id"
                        :comment="comment"
                        :post-id="post.id"
                        :can-comment="false"
                    />

                    <p
                        v-if="comments.length === 0"
                        class="rounded-card border border-line bg-surface-card p-6 text-center text-sm text-ink-muted"
                    >
                        No comments yet.
                    </p>
                </section>
            </div>
        </div>
    </div>
</template>
