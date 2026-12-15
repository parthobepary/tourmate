<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import ReportDialog from '@/Components/ReportDialog.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useCopyLink } from '@/Composables/useCopyLink';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * One post in the feed.
 *
 * The card is a Facebook-style card: the author at the top, the photos
 * in a grid, the text, and the actions underneath.
 */
const props = defineProps({
    post: {
        type: Object,
        required: true,
    },
    // Whether the reader has already liked the post.
    isLiked: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user ?? null);

const busy = ref(false);
const reporting = ref(false);

// The card's own copy of the like and the count. They start as the
// server left them and move with the reader's taps, because the
// request keeps the component's state and the fresh props never
// arrive.
const liked = ref(props.isLiked);
const likesCount = ref(props.post.likes_count ?? 0);

const { copied, failed, copy } = useCopyLink('Link copied');

/**
 * The address of this post.
 *
 * The page may have been served under any host, so the link is built
 * from the address in the bar rather than from a hard-coded domain.
 */
const postUrl = computed(() => {
    if (typeof window === 'undefined') {
        return '';
    }

    return new URL(route('posts.show', props.post.id), window.location.origin).href;
});

/**
 * Copy the link to this post, so it can be shared.
 */
function share() {
    copy(postUrl.value);
}

const isMine = computed(
    () => currentUser.value?.id === props.post.author?.id,
);

const visibilityLabels = {
    public: 'Public',
    followers: 'Followers only',
    members: 'Trip members only',
    private: 'Only me',
};

const visibility = computed(
    () => visibilityLabels[props.post.visibility] ?? props.post.visibility,
);

const posted = computed(() => {
    if (! props.post.created_at) {
        return '';
    }

    return new Date(props.post.created_at).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
});

/**
 * The post as the server has just left it.
 *
 * The page keeps its props up to date even when the component's own
 * state is preserved, so this is where the count the server wrote
 * lives. The feed holds a list of posts and the post page holds one,
 * so both shapes are looked for.
 */
function freshPost() {
    const shared = page.props;

    const list = shared.posts?.data;

    if (Array.isArray(list)) {
        // The id comes from the component's own props — the page's
        // props hold the list, not the single post.
        return list.find((entry) => entry.id === props.post.id) ?? null;
    }

    return shared.post ?? null;
}

/**
 * Like or un-like the post.
 *
 * The button waits for the server rather than guessing, so the count on
 * screen is the count that was written.
 *
 * The request keeps the component's state, so the server's answer does
 * not come back as fresh props on this component — the card keeps its
 * own copy of the like and puts it back the way the server left it.
 * Without this the button stays "Liked" after an unlike, because the
 * prop it reads is frozen.
 */
function toggleLike() {
    if (busy.value || ! currentUser.value) {
        return;
    }

    busy.value = true;

    const wasLiked = liked.value;
    const wasCount = likesCount.value;

    // The button moves straight away so it feels like a tap, and the
    // server's answer confirms it a moment later.
    liked.value = ! wasLiked;
    likesCount.value = Math.max(0, wasCount + (liked.value ? 1 : -1));

    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            // The server is the source of truth. It answers with
            // the count it wrote and the list of liked posts.
            const server = page.props.liked_post_ids ?? [];

            liked.value = server.includes(props.post.id);

            const fresh = freshPost();

            if (fresh && typeof fresh.likes_count === 'number') {
                likesCount.value = fresh.likes_count;
            }
        },
        onError: () => {
            // The request failed, so the optimistic change is
            // undone rather than left on screen.
            liked.value = wasLiked;
            likesCount.value = wasCount;
        },
        onFinish: () => {
            busy.value = false;
        },
    };

    // The two verbs are called separately on purpose. `router.post`
    // takes the options as its third argument, but `router.delete`
    // takes them as its second — so calling them through one name
    // would drop the options on the delete, and `onFinish` would never
    // run. The button would then stay disabled for good.
    if (liked.value) {
        router.post(route('posts.like', props.post.id), {}, options);
    } else {
        router.delete(route('posts.unlike', props.post.id), options);
    }
}

/**
 * Block the author, so their posts stop showing.
 */
function blockAuthor() {
    router.post(
        route('users.block', props.post.author.id),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <article
        class="overflow-hidden rounded-none border-x-0 border-t border-b border-line bg-surface-card shadow-card sm:rounded-card sm:border sm:shadow-card"
    >
        <!-- The author, and the trip the post is about. -->
        <header class="flex items-start gap-3 p-4">
            <Link
                :href="route('profile.show', post.author?.id)"
                class="shrink-0"
            >
                <UserAvatar
                    :url="post.author?.avatar_url"
                    :initials="post.author?.initials"
                    :name="post.author?.name"
                />
            </Link>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <Link
                        :href="route('profile.show', post.author?.id)"
                        class="inline-flex min-h-[2rem] items-center truncate text-sm font-semibold text-ink hover:underline"
                    >
                        {{ post.author?.name }}
                    </Link>

                    <span class="text-xs text-ink-faint">·</span>

                    <span class="text-xs text-ink-muted">
                        {{ posted }}
                    </span>
                </div>

                <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-ink-muted">
                    <span
                        class="inline-flex items-center gap-1"
                        :title="visibility"
                    >
                        <svg
                            class="size-3 text-ink-faint"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                            />
                        </svg>

                        {{ visibility }}
                    </span>

                    <template v-if="post.destination || post.traveled_on">
                        <span class="text-xs text-ink-faint">·</span>

                        <span class="inline-flex items-center gap-1">
                            <svg
                                class="size-3 text-ink-faint"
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

                            {{ post.destination || post.traveled_on }}
                        </span>
                    </template>
                </p>
            </div>

            <!-- The report and block actions. A post of your own has
                 neither — there is nothing to report about it, and you
                 cannot block yourself. -->
            <Dropdown
                v-if="currentUser && ! isMine"
                align="right"
                width="48"
            >
                <template #trigger>
                    <button
                        type="button"
                        class="inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center rounded-lg p-2 text-ink-faint transition-colors hover:bg-surface-sunken hover:text-ink"
                        aria-label="More actions"
                    >
                        <svg
                            class="size-5"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                            aria-hidden="true"
                        >
                            <path d="M10 6a2 2 0 100-4 2 2 0 000 4zM10 12a2 2 0 100-4 2 2 0 000 4zM10 18a2 2 0 100-4 2 2 0 000 4z" />
                        </svg>
                    </button>
                </template>

                <template #content>
                    <button
                        type="button"
                        class="block w-full px-4 py-2.5 text-start text-sm leading-5 text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus:bg-surface-sunken focus:text-ink focus:outline-none"
                        @click="reporting = true"
                    >
                        Report this post
                    </button>

                    <button
                        type="button"
                        class="block w-full px-4 py-2.5 text-start text-sm leading-5 text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus:bg-surface-sunken focus:text-ink focus:outline-none"
                        @click="blockAuthor"
                    >
                        Block {{ post.author?.name }}
                    </button>
                </template>
            </Dropdown>
        </header>

        <!-- The text. -->
        <p
            v-if="post.body"
            class="whitespace-pre-line px-4 pb-3 text-sm leading-relaxed text-ink"
        >
            {{ post.body }}
        </p>

        <!-- The photos. The first one spans the row on its own, so a
             single photo is not shrunk into a square. -->
        <div
            v-if="post.photos?.length"
            class="grid gap-0.5"
            :class="post.photos.length === 1 ? 'grid-cols-1' : 'grid-cols-2'"
        >
            <Link
                v-for="(photo, index) in post.photos"
                :key="photo.id"
                :href="route('posts.show', post.id)"
                class="overflow-hidden bg-surface-sunken"
                :class="post.photos.length === 3 && index === 0 ? 'col-span-2 row-span-2' : ''"
            >
                <img
                    :src="photo.url"
                    alt=""
                    class="aspect-square w-full object-cover"
                    :class="post.photos.length === 1 ? 'aspect-[4/3]' : ''"
                    loading="lazy"
                >
            </Link>
        </div>

        <!-- The trip the post is about. -->
        <div
            v-if="post.trip"
            class="mx-4 my-3 flex items-center gap-2 rounded-lg bg-surface-sunken px-3 py-2"
        >
            <svg
                class="size-4 shrink-0 text-ink-faint"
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

            <Link
                :href="route('tours.show', post.trip.slug)"
                class="inline-flex min-h-[2rem] items-center truncate text-sm font-medium text-ink hover:underline"
            >
                {{ post.trip.title }}
            </Link>
        </div>

        <!-- The counts. -->
        <div
            v-if="likesCount || post.comments_count"
            class="flex items-center gap-4 px-4 py-2 text-xs text-ink-muted"
        >
            <span v-if="likesCount" class="inline-flex items-center gap-1">
                <svg
                    class="size-3.5 text-brand-600"
                    fill="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path
                        d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"
                    />
                </svg>

                {{ likesCount }}
            </span>

            <Link
                v-if="post.comments_count"
                :href="route('posts.show', post.id)"
                class="inline-flex min-h-[2rem] items-center hover:underline"
            >
                {{ post.comments_count }}
                {{ post.comments_count === 1 ? 'comment' : 'comments' }}
            </Link>
        </div>

        <!-- The actions. -->
        <div class="flex items-center border-t border-line">
            <button
                type="button"
                class="flex flex-1 items-center justify-center gap-1.5 px-2 py-2.5 text-sm font-medium transition-colors"
                :class="liked ? 'text-brand-700' : 'text-ink-muted hover:bg-surface-sunken hover:text-ink'"
                :disabled="busy || ! currentUser"
                :aria-pressed="liked"
                @click="toggleLike"
            >
                <svg
                    class="size-4"
                    :fill="liked ? 'currentColor' : 'none'"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"
                    />
                </svg>

                {{ liked ? 'Liked' : 'Like' }}
            </button>

            <Link
                :href="route('posts.show', post.id)"
                class="flex flex-1 items-center justify-center gap-1.5 px-2 py-2.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink"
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
                        d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"
                    />
                </svg>

                Comment
            </Link>

            <!-- The share action copies the link. There is no public
                 post feed to share into yet, so a link is the share. -->
            <button
                type="button"
                class="flex flex-1 items-center justify-center gap-1.5 px-2 py-2.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink"
                @click="share"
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
                        d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"
                    />
                </svg>

                Share
            </button>
        </div>

        <!-- The note that the link was copied. It sits under the action
             bar so it does not move the buttons around. -->
        <p
            v-if="copied || failed"
            class="border-t border-line px-4 py-2 text-xs"
            :class="failed ? 'text-danger-600' : 'text-success-700'"
            role="status"
        >
            <template v-if="copied">
                Link copied. Paste it wherever you like.
            </template>

            <template v-else>
                The link could not be copied automatically. Copy it from
                the address bar instead.
            </template>
        </p>
    </article>

    <!-- Reporting the post. -->
    <ReportDialog
        :show="reporting"
        subject-key="travel_post_id"
        :subject-id="post.id"
        :subject-name="post.author?.name"
        @close="reporting = false"
    />
</template>
