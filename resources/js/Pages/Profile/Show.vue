<script setup>
import Card from '@/Components/Card.vue';
import PostCard from '@/Pages/TravelPosts/Partials/PostCard.vue';
import PublicNav from '@/Components/PublicNav.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import TourPlanCard from '@/Pages/TourPlans/Partials/TourPlanCard.vue';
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
    posts: {
        type: Array,
        default: () => [],
    },
});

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

        <main class="page-body">
            <div class="mx-auto max-w-4xl space-y-6 page-gutter">
                <Card>
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                        <div class="rounded-full bg-brand-50 p-1.5">
                            <UserAvatar
                                :url="profile.avatar_url"
                                :initials="profile.initials"
                                :name="profile.name"
                                size="xl"
                            />
                        </div>

                        <div class="min-w-0 flex-1">
                            <h1 class="text-2xl font-bold tracking-tight text-ink">
                                {{ profile.name }}
                            </h1>

                            <dl class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-ink-muted">
                                <div v-if="profile.city" class="flex gap-1">
                                    <dt class="sr-only">City</dt>
                                    <dd>{{ profile.city }}</dd>
                                </div>
                                <div v-if="joined" class="flex gap-1">
                                    <dt>Joined</dt>
                                    <dd>{{ joined }}</dd>
                                </div>
                                <div class="flex gap-1">
                                    <dt>Followers</dt>
                                    <dd>{{ profile.followers_count ?? 0 }}</dd>
                                </div>
                                <div class="flex gap-1">
                                    <dt>Following</dt>
                                    <dd>{{ profile.following_count ?? 0 }}</dd>
                                </div>
                            </dl>

                            <p
                                v-if="profile.bio"
                                class="mt-4 whitespace-pre-line text-sm leading-relaxed text-ink-muted"
                            >
                                {{ profile.bio }}
                            </p>
                            <p v-else class="mt-4 text-sm italic text-ink-faint">
                                {{ profile.name }} hasn't written anything yet.
                            </p>

                            <!-- The travel preferences, so somebody can
                                 tell whether the two of them would suit
                                 each other. Every field here is a choice
                                 about how the person travels — nothing
                                 protected is shown or inferred. -->
                            <div
                                v-if="profile.travel_style_label || profile.pace_label || budgetBand || (profile.interests && profile.interests.length)"
                                class="mt-5 border-t border-line pt-5"
                            >
                                <h2 class="text-sm font-semibold text-ink">
                                    How they like to travel
                                </h2>

                                <dl
                                    class="mt-3 grid gap-x-6 gap-y-2 text-sm text-ink-muted sm:grid-cols-2"
                                >
                                    <div
                                        v-if="profile.travel_style_label"
                                        class="flex gap-2"
                                    >
                                        <dt class="w-16 shrink-0 text-xs font-medium uppercase tracking-wide text-ink-faint">
                                            Style
                                        </dt>
                                        <dd>{{ profile.travel_style_label }}</dd>
                                    </div>

                                    <div
                                        v-if="profile.pace_label"
                                        class="flex gap-2"
                                    >
                                        <dt class="w-16 shrink-0 text-xs font-medium uppercase tracking-wide text-ink-faint">
                                            Pace
                                        </dt>
                                        <dd>{{ profile.pace_label }}</dd>
                                    </div>

                                    <div
                                        v-if="budgetBand"
                                        class="flex gap-2"
                                    >
                                        <dt class="w-16 shrink-0 text-xs font-medium uppercase tracking-wide text-ink-faint">
                                            Budget
                                        </dt>
                                        <dd>{{ budgetBand }}</dd>
                                    </div>
                                </dl>

                                <ul
                                    v-if="profile.interests && profile.interests.length"
                                    class="mt-3 flex flex-wrap gap-1.5"
                                >
                                    <li
                                        v-for="interest in profile.interests"
                                        :key="interest"
                                        class="inline-flex rounded-full bg-surface-sunken px-2.5 py-1 text-xs font-medium text-ink-muted"
                                    >
                                        {{ interest }}
                                    </li>
                                </ul>
                            </div>

                            <!-- The details are what the traveller wrote.
                                 Nothing here is checked against anything,
                                 so the page says so plainly rather than
                                 letting somebody assume otherwise. -->
                            <p class="mt-5 text-xs leading-relaxed text-ink-faint">
                                These details are written by
                                {{ profile.name }} and are not identity
                                verified. Contact details are never shown
                                here — they are shared only once you are
                                on a trip together.
                            </p>

                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                <Link
                                    v-if="profile.is_own_profile"
                                    :href="route('profile.edit')"
                                    class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                                >
                                    Edit your profile
                                </Link>

                                <template v-else>
                                    <!-- A blocked person cannot be
                                         followed, so the follow button
                                         is not offered while the block
                                         stands. -->
                                    <button
                                        v-if="! profile.is_blocked"
                                        type="button"
                                        class="btn-primary"
                                        @click="toggleFollow"
                                    >
                                        {{ profile.is_following ? 'Unfollow' : 'Follow' }}
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-secondary"
                                        @click="toggleBlock"
                                    >
                                        {{ profile.is_blocked ? 'Unblock' : 'Block' }}
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </Card>

                <!-- The posts. -->
                <div class="space-y-4">
                    <h2 class="section-title text-lg">Posts</h2>

                    <p
                        v-if="posts.length === 0"
                        class="rounded-card border border-line bg-surface-card p-6 text-center text-sm text-ink-muted"
                    >
                        No posts yet.
                    </p>

                    <PostCard
                        v-for="post in posts"
                        :key="post.id"
                        :post="post"
                    />
                </div>

                <Card>
                    <h2 class="section-title text-lg">Trips</h2>

                    <p v-if="trips.length === 0" class="mt-2 text-sm text-ink-muted">
                        No trips yet.
                    </p>

                    <div
                        v-else
                        class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <TourPlanCard
                            v-for="trip in trips"
                            :key="trip.id"
                            :trip="trip"
                        />
                    </div>
                </Card>
            </div>
        </main>
    </div>
</template>
