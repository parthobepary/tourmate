<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import PostCard from '@/Pages/TravelPosts/Partials/PostCard.vue';
import FeedRail from '@/Pages/TravelPosts/Partials/FeedRail.vue';
import TripStories from '@/Pages/TravelPosts/Partials/TripStories.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import PublicNav from '@/Components/PublicNav.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    posts: {
        type: Object,
        required: true,
    },
    upcoming_trips: {
        type: Array,
        default: () => [],
    },
    my_next_trips: {
        type: Array,
        default: () => [],
    },
    suggested_travellers: {
        type: Array,
        default: () => [],
    },
    // The ids of the posts the reader has already liked.
    liked_post_ids: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
const firstName = computed(() => (page.props.auth?.user?.name ?? '').split(' ')[0]);
</script>

<template>
    <Head title="Travel feed" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #rail>
            <FeedRail :trips="my_next_trips" :travellers="suggested_travellers" />
        </template>

        <h1 class="sr-only">Travel feed</h1>

        <div class="mx-auto max-w-[42.5rem] space-y-2 pb-4 sm:space-y-4 sm:px-4 sm:py-5">
            <!-- The composer. -->
            <div class="bg-surface-card px-4 pb-1 pt-3 shadow-card sm:rounded-card">
                <div class="flex items-center gap-2 pb-3">
                    <Link :href="route('profile.show', $page.props.auth.user.uuid)">
                        <UserAvatar
                            :url="$page.props.auth.user.avatar_url"
                            :initials="$page.props.auth.user.initials"
                            :name="$page.props.auth.user.name"
                        />
                    </Link>

                    <Link
                        :href="route('posts.create')"
                        class="min-w-0 flex-1 truncate rounded-full bg-surface-sunken px-4 py-2.5 text-[15px] text-ink-muted transition-colors hover:bg-line sm:text-[17px]"
                    >
                        What's on your mind?
                        <span class="sr-only">{{ firstName }}</span>
                    </Link>
                </div>

                <div class="flex gap-1 border-t border-line py-1">
                    <Link :href="route('posts.create')" class="post-action">
                        <AppIcon name="photo" class="text-emerald-500" />
                        Photo
                    </Link>

                    <Link :href="route('tours.create')" class="post-action">
                        <AppIcon name="trips" class="text-brand-600" />
                        Trip
                    </Link>

                    <Link :href="route('places.index')" class="post-action">
                        <AppIcon name="place" class="text-rose-500" />
                        Places
                    </Link>
                </div>
            </div>

            <TripStories :trips="upcoming_trips" />

            <PostCard
                v-for="post in posts.data"
                :key="post.id"
                :post="post"
                :is-liked="liked_post_ids.includes(post.id)"
            />

            <p
                v-if="posts.data.length === 0"
                class="bg-surface-card p-8 text-center text-[15px] text-ink-muted shadow-card sm:rounded-card"
            >
                Nothing here yet. Follow some travellers, or write the first
                post.
            </p>

            <div class="px-4 sm:px-0">
                <PaginationLinks :paginator="posts" noun="posts" />
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-[42.5rem] space-y-4 page-gutter">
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
