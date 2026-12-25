<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import PostCard from '@/Pages/TravelPosts/Partials/PostCard.vue';
import PublicNav from '@/Components/PublicNav.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import TourPlanCard from '@/Pages/TourPlans/Partials/TourPlanCard.vue';
import TripRecord from '@/Pages/Profile/Partials/TripRecord.vue';
import { avatarColor } from '@/Composables/avatarColors';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
    trips: {
        type: Array,
        default: () => [],
    },
    // The trips this person actually travelled on, newest first.
    completed_trips: {
        type: Array,
        default: () => [],
    },
    posts: {
        type: Array,
        default: () => [],
    },
    // The ids of the posts here the reader has already liked.
    liked_post_ids: {
        type: Array,
        default: () => [],
    },
});

const hasPreferences = computed(() => Boolean(
    props.profile.travel_style_label
    || props.profile.pace_label
    || budgetBand.value
    || props.profile.interests?.length,
));

const joined = computed(() => {
    if (!props.profile.joined_at) {
        return null;
    }

    return new Date(props.profile.joined_at).toLocaleDateString(undefined, {
        month: 'long',
        year: 'numeric',
    });
});

/**
 * The traveller's budget, as a band.
 *
 * The exact figure is never published — only the floor and the ceiling.
 */
const budgetBand = computed(() => {
    const min = props.profile.budget_min;
    const max = props.profile.budget_max;

    if (min !== null && min !== undefined && max !== null && max !== undefined) {
        return `${formatAmount(min)} – ${formatAmount(max)}`;
    }

    if (min !== null && min !== undefined) {
        return `From ${formatAmount(min)}`;
    }

    if (max !== null && max !== undefined) {
        return `Up to ${formatAmount(max)}`;
    }

    return null;
});

/**
 * The amount, in taka.
 *
 * The budget is stored in minor units — paisa — so it is divided out
 * before it is shown.
 */
function formatAmount(value) {
    const major = Number(value) / 100;

    return `৳${major.toLocaleString(undefined, {
        maximumFractionDigits: 0,
    })}`;
}

/**
 * Follow or un-follow the person.
 *
 * The two directions are separate routes, and the second one is a
 * DELETE — so the verb is chosen, not always a POST.
 *
 * The verbs are called separately on purpose. `router.post` takes the
 * options as its third argument, but `router.delete` takes them as its
 * second — so calling them through one name would drop the options on
 * the delete.
 */
function toggleFollow() {
    const options = { preserveScroll: true };

    if (props.profile.is_following) {
        router.delete(route('users.unfollow', props.profile.id), options);
    } else {
        router.post(route('users.follow', props.profile.id), {}, options);
    }
}

/**
 * Block or unblock the person.
 */
function toggleBlock() {
    const options = { preserveScroll: true };

    if (props.profile.is_blocked) {
        router.delete(route('users.unblock', props.profile.id), options);
    } else {
        router.post(route('users.block', props.profile.id), {}, options);
    }
}
</script>

<template>
    <Head :title="profile.name" />

    <div class="min-h-screen bg-surface-page">
        <PublicNav />

        <main>
            <!-- The cover, the photo and the name. -->
            <div class="bg-surface-card shadow-card">
                <div class="mx-auto max-w-5xl">
                    <div
                        class="relative h-36 overflow-hidden sm:h-56 sm:rounded-b-lg"
                        :class="avatarColor(profile.id).bg"
                        aria-hidden="true"
                    >
                        <AppIcon name="trips" class="absolute -bottom-6 right-4 !size-40 text-white/20 sm:!size-56" />
                        <span class="absolute inset-0 bg-gradient-to-t from-black/25 to-transparent" />
                    </div>

                    <div class="flex flex-col items-center gap-3 px-4 pb-4 text-center sm:flex-row sm:items-end sm:gap-5 sm:px-8 sm:text-left">
                        <UserAvatar
                            class="relative -mt-16 !size-32 !ring-4 !ring-surface-card sm:-mt-9 sm:!size-40"
                            :url="profile.avatar_url"
                            :initials="profile.initials"
                            :name="profile.name"
                            :tone="avatarColor(profile.id)"
                            size="xl"
                        />

                        <div class="min-w-0 flex-1 sm:pb-3">
                            <h1 class="text-[1.75rem] font-bold leading-tight text-ink sm:text-[2rem]">
                                {{ profile.name }}
                            </h1>

                            <p class="mt-1 text-[15px] font-medium text-ink-muted">
                                {{ profile.followers_count ?? 0 }}
                                {{ profile.followers_count === 1 ? 'follower' : 'followers' }}
                                <span aria-hidden="true">·</span>
                                {{ profile.following_count ?? 0 }} following
                            </p>
                        </div>

                        <div class="flex w-full gap-2 sm:w-auto sm:pb-3">
                            <Link
                                v-if="profile.is_own_profile"
                                :href="route('profile.edit')"
                                class="btn-secondary flex-1"
                            >
                                Edit profile
                            </Link>

                            <template v-else>
                                <!-- A blocked person cannot be followed, so
                                     the follow button is not offered while
                                     the block stands. -->
                                <button
                                    v-if="! profile.is_blocked"
                                    type="button"
                                    class="flex-1"
                                    :class="profile.is_following ? 'btn-secondary' : 'btn-primary'"
                                    @click="toggleFollow"
                                >
                                    {{ profile.is_following ? 'Unfollow' : 'Follow' }}
                                </button>

                                <button
                                    type="button"
                                    class="btn-secondary flex-1"
                                    @click="toggleBlock"
                                >
                                    {{ profile.is_blocked ? 'Unblock' : 'Block' }}
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mx-auto grid max-w-5xl items-start gap-3 py-3 sm:gap-4 sm:px-4 sm:py-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                <div class="space-y-3 sm:space-y-4 lg:sticky lg:top-[4.5rem]">
                    <section class="bg-surface-card p-4 shadow-card sm:rounded-card">
                        <h2 class="text-xl font-bold text-ink">Intro</h2>

                        <p
                            v-if="profile.bio"
                            class="mt-3 whitespace-pre-line text-[15px] leading-5 text-ink"
                        >{{ profile.bio }}</p>

                        <p v-else class="mt-3 text-[15px] text-ink-muted">
                            {{ profile.name }} hasn't written anything yet.
                        </p>

                        <ul class="mt-4 space-y-3 text-[15px] text-ink">
                            <li v-if="profile.city" class="flex items-center gap-3">
                                <AppIcon name="place" class="shrink-0 text-ink-muted" />
                                <span>Lives in <strong class="font-semibold">{{ profile.city }}</strong></span>
                            </li>

                            <li v-if="joined" class="flex items-center gap-3">
                                <AppIcon name="star" class="shrink-0 text-ink-muted" />
                                <span>Joined {{ joined }}</span>
                            </li>
                        </ul>

                        <!-- How the person travels, so somebody can tell
                             whether the two of them would suit each other.
                             Nothing protected is shown or inferred. -->
                        <div v-if="hasPreferences" class="mt-4 border-t border-line pt-4">
                            <h3 class="text-[17px] font-semibold text-ink">How they like to travel</h3>

                            <dl class="mt-2 space-y-1.5 text-[15px]">
                                <div v-if="profile.travel_style_label" class="flex gap-2">
                                    <dt class="w-16 shrink-0 text-ink-muted">Style</dt>
                                    <dd>{{ profile.travel_style_label }}</dd>
                                </div>

                                <div v-if="profile.pace_label" class="flex gap-2">
                                    <dt class="w-16 shrink-0 text-ink-muted">Pace</dt>
                                    <dd>{{ profile.pace_label }}</dd>
                                </div>

                                <div v-if="budgetBand" class="flex gap-2">
                                    <dt class="w-16 shrink-0 text-ink-muted">Budget</dt>
                                    <dd>{{ budgetBand }}</dd>
                                </div>
                            </dl>

                            <ul v-if="profile.interests?.length" class="mt-3 flex flex-wrap gap-1.5">
                                <li
                                    v-for="interest in profile.interests"
                                    :key="interest"
                                    class="rounded-full bg-surface-sunken px-3 py-1 text-sm font-medium text-ink"
                                >
                                    {{ interest }}
                                </li>
                            </ul>
                        </div>

                        <!-- The details are what the traveller wrote, and
                             the page says so plainly. -->
                        <p class="mt-4 text-[13px] leading-relaxed text-ink-muted">
                            These details are written by {{ profile.name }} and
                            are not identity verified. Contact details are never
                            shown here — they are shared only once you are on a
                            trip together.
                        </p>
                    </section>

                    <!-- What their trip record says. The trust signal
                         somebody reads before travelling with a
                         stranger. -->
                    <section>
                        <TripRecord
                            :record="profile.record"
                            :name="profile.name"
                        />
                    </section>

                    <section
                        v-if="completed_trips.length"
                        class="bg-surface-card p-4 shadow-card sm:rounded-card"
                    >
                        <h2 class="text-xl font-bold text-ink">Trips completed</h2>

                        <p class="mt-1 text-[13px] text-ink-muted">
                            Closed off by their planner, who confirmed who
                            travelled.
                        </p>

                        <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                            <li v-for="trip in completed_trips" :key="trip.id">
                                <TourPlanCard :trip="trip" />
                            </li>
                        </ul>
                    </section>

                    <section class="bg-surface-card p-4 shadow-card sm:rounded-card">
                        <h2 class="text-xl font-bold text-ink">Trips</h2>

                        <p v-if="trips.length === 0" class="mt-2 text-[15px] text-ink-muted">
                            No trips yet.
                        </p>

                        <ul v-else class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                            <li v-for="trip in trips" :key="trip.id">
                                <TourPlanCard :trip="trip" />
                            </li>
                        </ul>
                    </section>
                </div>

                <div class="space-y-3 sm:space-y-4">
                    <h2 class="bg-surface-card p-4 text-xl font-bold text-ink shadow-card sm:rounded-card">Posts</h2>

                    <p
                        v-if="posts.length === 0"
                        class="bg-surface-card p-6 text-center text-[15px] text-ink-muted shadow-card sm:rounded-card"
                    >
                        No posts yet.
                    </p>

                    <PostCard
                        v-for="post in posts"
                        :key="post.id"
                        :post="post"
                        :is-liked="liked_post_ids.includes(post.id)"
                    />
                </div>
            </div>
        </main>
    </div>
</template>
