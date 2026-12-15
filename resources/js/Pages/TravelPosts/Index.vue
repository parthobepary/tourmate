<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import PostCard from '@/Pages/TravelPosts/Partials/PostCard.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import PublicNav from '@/Components/PublicNav.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    posts: {
        type: Object,
        required: true,
    },
    // The ids of the posts the reader has already liked.
    liked_post_ids: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
</script>

<template>
    <Head title="Travel feed" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                title="Travel feed"
                description="Stories and photographs from other travellers."
                width="max-w-2xl"
            >
                <Link
                    :href="route('posts.create')"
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

                    Write a post
                </Link>
            </PageHeader>
        </template>

        <div class="page-body">
            <div
                class="mx-auto max-w-2xl sm:space-y-6"
            >
                <!-- The composer. On a phone it sits at the top of the
                     feed as a pill that says what is on your mind, the
                     way Facebook puts it there. -->
                <div
                    class="flex items-center gap-3 border-b border-line bg-surface-card px-4 py-3 sm:mb-6 sm:rounded-card sm:border"
                >
                    <UserAvatar
                        :url="$page.props.auth.user.avatar_url"
                        :initials="$page.props.auth.user.initials"
                        :name="$page.props.auth.user.name"
                        size="sm"
                    />

                    <Link
                        :href="route('posts.create')"
                        class="flex-1 rounded-full bg-surface-sunken px-4 py-2.5 text-sm text-ink-muted transition-colors hover:bg-line"
                    >
                        What's on your mind?
                    </Link>
                </div>

                <div class="space-y-0 sm:space-y-6">
                    <PostCard
                        v-for="post in posts.data"
                        :key="post.id"
                        :post="post"
                        :is-liked="liked_post_ids.includes(post.id)"
                    />
                </div>

                <p
                    v-if="posts.data.length === 0"
                    class="mx-4 mt-4 rounded-card border border-line bg-surface-card p-8 text-center text-sm text-ink-muted sm:mx-0"
                >
                    Nothing here yet. Follow some travellers, or write the first
                    post.
                </p>

                <div class="px-4 sm:px-0">
                    <PaginationLinks :paginator="posts" noun="posts" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-2xl space-y-6 page-gutter">
                <PageHeader
                    title="Travel feed"
                    description="Stories and photographs from other travellers."
                />

                <PostCard
                    v-for="post in posts.data"
                    :key="post.id"
                    :post="post"
                    :is-liked="liked_post_ids.includes(post.id)"
                />

                <p
                    v-if="posts.data.length === 0"
                    class="rounded-card border border-line bg-surface-card p-8 text-center text-sm text-ink-muted"
                >
                    Nothing here yet.
                </p>

                <PaginationLinks :paginator="posts" noun="posts" />
            </div>
        </div>
    </div>
</template>
