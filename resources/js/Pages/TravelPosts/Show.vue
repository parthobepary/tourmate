<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CommentThread from '@/Pages/TravelPosts/Partials/CommentThread.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Modal from '@/Components/Modal.vue';
import PostCard from '@/Pages/TravelPosts/Partials/PostCard.vue';
import PublicNav from '@/Components/PublicNav.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router, usePage, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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
    if (form.processing || ! form.body.trim()) {
        return;
    }

    form.parent_id = parentId;

    form.post(route('posts.comments.store', props.post.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('body', 'parent_id');
        },
    });
}

// Removing a post cannot be undone, so it is asked about first.
const confirmDelete = ref(false);
const deleting = ref(false);

function destroy() {
    deleting.value = true;

    router.delete(route('posts.destroy', props.post.id), {
        onFinish: () => {
            deleting.value = false;
            confirmDelete.value = false;
        },
    });
}
</script>

<template>
    <Head :title="post.author?.name ?? 'Post'" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                :title="`${post.author?.name ?? 'A traveller'}'s post`"
                width="max-w-2xl"
            >
                <template v-if="can_edit">
                    <Link
                        :href="route('posts.edit', post.id)"
                        class="btn-secondary"
                    >
                        Edit
                    </Link>

                    <button
                        type="button"
                        class="btn-secondary text-danger-700"
                        @click="confirmDelete = true"
                    >
                        Delete
                    </button>
                </template>
            </PageHeader>
        </template>

        <div class="py-3 sm:py-5">
            <div class="mx-auto max-w-2xl space-y-2 sm:space-y-4 sm:px-4 lg:px-6">
                <PostCard
                    :post="post"
                    :is-liked="is_liked"
                />

                <section
                    class="space-y-3 bg-surface-card p-4 shadow-card sm:rounded-card"
                    aria-label="Comments"
                >
                    <CommentThread
                        v-for="entry in comments"
                        :key="entry.id"
                        :comment="entry"
                        :post-id="post.id"
                        :can-comment="can_comment"
                    />

                    <p
                        v-if="comments.length === 0"
                        class="py-4 text-center text-[15px] text-ink-muted"
                    >
                        No comments yet.
                    </p>

                    <!-- The composer. -->
                    <form
                        v-if="can_comment"
                        class="flex items-start gap-2 border-t border-line pt-3"
                        @submit.prevent="comment()"
                    >
                        <UserAvatar
                            :url="page.props.auth.user.avatar_url"
                            :initials="page.props.auth.user.initials"
                            :name="page.props.auth.user.name"
                            size="sm"
                        />

                        <div class="min-w-0 flex-1">
                            <div class="flex items-end gap-1 rounded-2xl bg-surface-sunken pl-3 pr-1">
                                <textarea
                                    id="body"
                                    v-model="form.body"
                                    rows="1"
                                    maxlength="2000"
                                    class="comment-box"
                                    placeholder="Write a comment…"
                                    aria-label="Write a comment"
                                    @keydown.enter.exact.prevent="comment()"
                                />

                                <button
                                    type="submit"
                                    class="flex size-9 shrink-0 items-center justify-center rounded-full text-brand-600 hover:bg-line disabled:text-ink-faint"
                                    aria-label="Send comment"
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
                        </div>
                    </form>
                </section>
            </div>
        </div>

        <Modal
            :show="confirmDelete"
            max-width="sm"
            @close="confirmDelete = false"
        >
            <div class="p-5">
                <h2 class="text-xl font-bold text-ink">Delete this post?</h2>

                <p class="mt-2 text-[15px] text-ink-muted">
                    The photos and the comments go with it. This cannot be
                    undone.
                </p>

                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="confirmDelete = false"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="btn-danger"
                        :disabled="deleting"
                        @click="destroy"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="py-3 sm:py-5">
            <div class="mx-auto max-w-2xl space-y-2 sm:space-y-4 sm:px-4">
                <PostCard
                    :post="post"
                    :is-liked="is_liked"
                />

                <section
                    class="space-y-3 bg-surface-card p-4 shadow-card sm:rounded-card"
                    aria-label="Comments"
                >
                    <CommentThread
                        v-for="entry in comments"
                        :key="entry.id"
                        :comment="entry"
                        :post-id="post.id"
                        :can-comment="false"
                    />

                    <p
                        v-if="comments.length === 0"
                        class="py-4 text-center text-[15px] text-ink-muted"
                    >
                        No comments yet.
                    </p>

                    <p class="border-t border-line pt-3 text-center text-[15px] text-ink-muted">
                        <Link :href="route('login')" class="link-brand">Log in</Link>
                        to join the conversation.
                    </p>
                </section>
            </div>
        </div>
    </div>
</template>
