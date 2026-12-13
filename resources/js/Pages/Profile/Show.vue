<script setup>
import Card from '@/Components/Card.vue';
import PublicNav from '@/Components/PublicNav.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import TourPlanCard from '@/Pages/TourPlans/Partials/TourPlanCard.vue';
import { Head, Link } from '@inertiajs/vue3';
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
</script>

<template>
    <Head :title="profile.name" />

    <div class="min-h-screen bg-surface-page">
        <PublicNav />

        <main class="py-12">
            <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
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

                            <Link
                                v-if="profile.is_own_profile"
                                :href="route('profile.edit')"
                                class="mt-3 inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                            >
                                Edit your profile
                            </Link>
                        </div>
                    </div>
                </Card>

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
