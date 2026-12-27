<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import Dropdown from '@/Components/Dropdown.vue';
import ReactionButton from '@/Pages/TravelPosts/Partials/ReactionButton.vue';
import ReactionIcon from '@/Components/ReactionIcon.vue';
import ReportDialog from '@/Components/ReportDialog.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { reactions } from '@/Composables/reactions';
import { timeAgo } from '@/Composables/useTimeAgo';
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

// Which reaction it is, and how many of each kind the post has.
const reaction = ref(serverReaction() ?? (props.isLiked ? 'like' : null));
const counts = ref(serverCounts() ?? {});

// The three commonest kinds, drawn beside the total.
const topReactions = computed(() => reactions
    .filter(({ key }) => counts.value[key] > 0)
    .sort((a, b) => counts.value[b.key] - counts.value[a.key])
    .slice(0, 3));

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

const posted = computed(() => timeAgo(props.post.created_at));

const travelled = computed(() => {
    if (! props.post.traveled_on) {
        return '';
    }

    return new Date(`${props.post.traveled_on}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
});

// A long story is folded, so one post does not fill the whole screen.
const expanded = ref(false);
const isLong = computed(() => (props.post.body?.length ?? 0) > 320);

// A short post with no photo is written larger.
const isShort = computed(
    () => ! props.post.photos?.length && (props.post.body?.length ?? 0) <= 85,
);

// At most five photos are drawn, and the last one says how many more
// there are.
const shownPhotos = computed(() => (props.post.photos ?? []).slice(0, 5));
const morePhotos = computed(() => (props.post.photos?.length ?? 0) - shownPhotos.value.length);

/**
 * How the photo at a position sits in the grid of six columns.
 */
function photoClass(index) {
    const count = shownPhotos.value.length;

    if (count === 1) {
        return 'col-span-6 max-h-[36rem]';
    }

    if (count === 2 || count === 4) {
        return 'col-span-3 aspect-square';
    }

    if (count === 3) {
        return index === 0 ? 'col-span-6 aspect-[16/10]' : 'col-span-3 aspect-square';
    }

    return index < 2 ? 'col-span-3 aspect-square' : 'col-span-2 aspect-square';
}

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

    // The feed pages its posts; a profile sends a plain list.
    const list = shared.posts?.data ?? shared.posts;

    if (Array.isArray(list)) {
        // The id comes from the component's own props — the page's
        // props hold the list, not the single post.
        return list.find((entry) => entry.id === props.post.id) ?? null;
    }

    return shared.post ?? null;
}

/**
 * The reader's reaction as the page's props have it.
 */
function serverReaction() {
    const mine = page.props.my_reactions;

    return mine ? (mine[props.post.id] ?? null) : undefined;
}

/**
 * How many of each reaction the post has, as the page's props have it.
 */
function serverCounts() {
    const counts = page.props.post_reactions;

    return counts ? { ...counts[props.post.id] } : undefined;
}

/**
 * React to the post, change the reaction, or take it back with null.
 *
 * The card moves straight away so it feels like a tap, and the server's
 * answer confirms it a moment later. The request keeps the component's
 * state, so the card keeps its own copy and puts it back the way the
 * server left it.
 */
function react(next) {
    if (busy.value || ! currentUser.value || next === reaction.value) {
        return;
    }

    busy.value = true;

    const was = {
        liked: liked.value,
        reaction: reaction.value,
        counts: { ...counts.value },
        total: likesCount.value,
    };

    const moved = { ...was.counts };

    if (was.reaction) {
        moved[was.reaction] = Math.max(0, (moved[was.reaction] ?? 0) - 1);
    }

    if (next) {
        moved[next] = (moved[next] ?? 0) + 1;
    }

    liked.value = Boolean(next);
    reaction.value = next;
    counts.value = moved;
    likesCount.value = Math.max(0, was.total + (next ? 1 : 0) - (was.reaction ? 1 : 0));

    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            // The server is the source of truth. A page that does not
            // send the reactions has nothing to say about them, so the
            // reader's own tap stands.
            const mine = serverReaction();

            if (mine !== undefined) {
                reaction.value = mine;
                liked.value = Boolean(mine);
                counts.value = serverCounts() ?? counts.value;
            }

            const fresh = freshPost();

            if (fresh && typeof fresh.likes_count === 'number') {
                likesCount.value = fresh.likes_count;
            }
        },
        onError: () => {
            // The request failed, so the optimistic change is
            // undone rather than left on screen.
            liked.value = was.liked;
            reaction.value = was.reaction;
            counts.value = was.counts;
            likesCount.value = was.total;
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
    if (next) {
        router.post(route('posts.like', props.post.id), { reaction: next }, options);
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
        class="overflow-visible rounded-none bg-surface-card shadow-card sm:rounded-card"
    >
        <!-- The author, and the trip the post is about. -->
        <header class="flex items-start gap-2.5 px-4 pt-3">
            <Link
                :href="route('profile.show', post.author?.uuid)"
                class="shrink-0"
            >
                <UserAvatar
                    :url="post.author?.avatar_url"
                    :initials="post.author?.initials"
                    :name="post.author?.name"
                />
            </Link>

            <div class="min-w-0 flex-1">
                <p class="text-[15px] leading-snug text-ink">
                    <Link
                        :href="route('profile.show', post.author?.uuid)"
                        class="font-semibold hover:underline"
                    >{{ post.author?.name }}</Link>

                    <span v-if="post.destination" class="text-ink-muted">
                        is in <span class="font-semibold text-ink">{{ post.destination }}</span>
                    </span>
                </p>

                <p class="flex flex-wrap items-center gap-x-1.5 text-[13px] text-ink-muted">
                    <Link :href="route('posts.show', post.id)" class="hover:underline">{{ posted }}</Link>
                    <span aria-hidden="true">·</span>

                    <template v-if="post.traveled_on">
                        <span>Travelled {{ travelled }}</span>
                        <span aria-hidden="true">·</span>
                    </template>

                    <span :title="visibility">
                        <AppIcon
                            :name="post.visibility === 'public' ? 'globe' : (post.visibility === 'private' ? 'lock' : 'people')"
                            class="!size-3.5"
                        />
                        <span class="sr-only">{{ visibility }}</span>
                    </span>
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
                        class="-mr-2 inline-flex size-9 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken"
                        aria-label="More actions"
                    >
                        <AppIcon name="more" />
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
        <div
            v-if="post.body"
            class="px-4 pb-3 pt-2 text-ink"
        >
            <p
                class="whitespace-pre-line break-words"
                :class="[
                    isShort ? 'text-2xl leading-8' : 'text-[15px] leading-5',
                    isLong && ! expanded ? 'line-clamp-5' : '',
                ]"
            >{{ post.body }}</p>

            <button
                v-if="isLong && ! expanded"
                type="button"
                class="mt-1 text-[15px] font-semibold text-ink-muted hover:underline"
                @click="expanded = true"
            >
                See more
            </button>
        </div>

        <!-- The photos, edge to edge. -->
        <div
            v-if="shownPhotos.length"
            class="mt-2 grid grid-cols-6 gap-0.5"
        >
            <Link
                v-for="(photo, index) in shownPhotos"
                :key="photo.id"
                :href="route('posts.show', post.id)"
                class="relative overflow-hidden bg-surface-sunken"
                :class="photoClass(index)"
            >
                <img
                    :src="photo.url"
                    :alt="`Photo ${index + 1} by ${post.author?.name}`"
                    class="h-full w-full object-cover"
                    loading="lazy"
                >

                <span
                    v-if="morePhotos > 0 && index === shownPhotos.length - 1"
                    class="absolute inset-0 flex items-center justify-center bg-black/50 text-3xl font-semibold text-white"
                >
                    +{{ morePhotos }}
                </span>
            </Link>
        </div>

        <!-- The trip the post is about. -->
        <Link
            v-if="post.trip"
            :href="route('tours.show', post.trip.slug)"
            class="flex items-center gap-3 bg-surface-sunken px-4 py-2.5 transition-colors hover:bg-line"
            :class="shownPhotos.length ? '' : 'mx-4 mb-1 rounded-lg'"
        >
            <AppIcon name="trips" class="shrink-0 text-ink-muted" />

            <span class="min-w-0">
                <span class="block truncate text-[13px] text-ink-muted">{{ post.trip.destination }}</span>
                <span class="block truncate text-[15px] font-semibold text-ink">{{ post.trip.title }}</span>
            </span>
        </Link>

        <!-- The counts. -->
        <div
            v-if="likesCount || post.comments_count"
            class="flex items-center justify-between px-4 py-2.5 text-[15px] text-ink-muted"
        >
            <span class="inline-flex items-center gap-1.5">
                <template v-if="likesCount">
                    <span class="flex">
                        <ReactionIcon
                            v-for="(kind, index) in topReactions"
                            :key="kind.key"
                            :name="kind.key"
                            :title="`${kind.label}: ${counts[kind.key]}`"
                            class="relative size-5 ring-2 ring-surface-card"
                            :class="index ? '-ml-1' : ''"
                            :style="{ zIndex: 3 - index }"
                        />
                    </span>
                    {{ likesCount }}
                    <span class="sr-only">reactions</span>
                </template>
            </span>

            <Link
                v-if="post.comments_count"
                :href="route('posts.show', post.id)"
                class="hover:underline"
            >
                {{ post.comments_count }}
                {{ post.comments_count === 1 ? 'comment' : 'comments' }}
            </Link>
        </div>

        <!-- The actions. -->
        <div class="mx-3 flex items-center gap-1 border-t border-line py-1">
            <ReactionButton
                :reaction="reaction"
                :disabled="! currentUser"
                @react="react"
            />

            <Link
                :href="route('posts.show', post.id)"
                class="post-action"
            >
                <AppIcon name="chat" class="!size-5" />
                Comment
            </Link>

            <!-- The share action copies the link. -->
            <button
                type="button"
                class="post-action"
                @click="share"
            >
                <AppIcon name="share" class="!size-5" />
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
