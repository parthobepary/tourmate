<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { interestStatusClasses, interestStatusLabels } from '@/Composables/interestStatus';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    tour: {
        type: Object,
        required: true,
    },
    interests: {
        type: Array,
        default: () => [],
    },
    can_respond: {
        type: Boolean,
        default: false,
    },
});

const pending = computed(() =>
    props.interests.filter((interest) => interest.status === 'pending'),
);

const responded = computed(() =>
    props.interests.filter((interest) => interest.status !== 'pending'),
);

// The application being answered right now. Its buttons are disabled
// until the server has replied, so a second click cannot send the answer
// twice.
const answering = ref(null);

function respond(interest, status) {
    if (answering.value !== null) {
        return;
    }

    answering.value = interest.id;

    router.patch(
        route('interests.update', interest.id),
        { status },
        {
            preserveScroll: true,
            onFinish: () => {
                answering.value = null;
            },
        },
    );
}
</script>

<template>
    <Head :title="`Applicants — ${tour.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="page-title">
                        Applicants
                    </h1>

                    <p class="mt-1.5 text-sm text-ink-muted">
                        <Link
                            :href="route('tours.show', tour.slug)"
                            class="inline-flex min-h-[2rem] items-center font-medium text-brand-700 hover:text-brand-800"
                        >
                            {{ tour.title }}
                        </Link>
                    </p>
                </div>

                <Link :href="route('tours.show', tour.slug)" class="btn-secondary">
                    Back to trip
                </Link>
            </div>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-6 page-gutter">
                <!-- The decision in one line: how many people are waiting
                     and how many seats are left. Without this the planner
                     has to count the list themselves. -->
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="card px-5 py-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Waiting
                        </p>
                        <p class="mt-1 text-2xl font-bold text-ink">
                            {{ pending.length }}
                        </p>
                    </div>

                    <div class="card px-5 py-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Seats left
                        </p>
                        <p
                            class="mt-1 text-2xl font-bold"
                            :class="tour.seats_left === 0 ? 'text-danger-600' : 'text-ink'"
                        >
                            {{ tour.seats_left }}
                        </p>
                    </div>

                    <div class="card px-5 py-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Answered
                        </p>
                        <p class="mt-1 text-2xl font-bold text-ink">
                            {{ responded.length }}
                        </p>
                    </div>
                </div>

                <EmptyState
                    v-if="interests.length === 0"
                    title="No applicants yet"
                    description="When someone applies to join your trip, they will appear here."
                />

                <Card v-if="pending.length > 0">
                    <h3 class="section-title text-lg">
                        Waiting for an answer
                    </h3>

                    <ul class="mt-4 divide-y divide-line">
                        <li
                            v-for="interest in pending"
                            :key="interest.id"
                            class="py-4 first:pt-0 last:pb-0"
                        >
                            <div class="flex items-start gap-4">
                                <UserAvatar
                                    :url="interest.applicant.avatar_url"
                                    :initials="interest.applicant.initials"
                                    :name="interest.applicant.name"
                                />

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <Link
                                            :href="interest.applicant.profile_url"
                                            class="inline-block py-1 font-medium text-ink hover:text-brand-800 hover:underline"
                                        >
                                            {{ interest.applicant.name }}
                                        </Link>

                                        <span
                                            v-if="interest.applicant.city"
                                            class="text-xs text-ink-muted"
                                        >
                                            {{ interest.applicant.city }}
                                        </span>
                                    </div>

                                    <p
                                        v-if="interest.message"
                                        class="mt-2 whitespace-pre-line text-sm text-ink-muted"
                                    >
                                        {{ interest.message }}
                                    </p>

                                    <p
                                        v-else
                                        class="mt-2 text-sm italic text-ink-faint"
                                    >
                                        They didn't leave a message.
                                    </p>

                                    <div
                                        v-if="can_respond"
                                        class="mt-4 flex gap-2"
                                    >
                                        <button
                                            type="button"
                                            :disabled="answering !== null"
                                            class="btn-primary px-3"
                                            @click="respond(interest, 'accepted')"
                                        >
                                            {{ answering === interest.id ? 'Accepting…' : 'Accept' }}
                                        </button>

                                        <button
                                            type="button"
                                            :disabled="answering !== null"
                                            class="btn-secondary px-3"
                                            @click="respond(interest, 'rejected')"
                                        >
                                            Decline
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </li>
                    </ul>
                </Card>

                <Card v-if="responded.length > 0">
                    <h3 class="section-title text-lg">
                        Already answered
                    </h3>

                    <ul class="mt-4 divide-y divide-line">
                        <li
                            v-for="interest in responded"
                            :key="interest.id"
                            class="flex items-center gap-4 py-4 first:pt-0 last:pb-0"
                        >
                            <UserAvatar
                                :url="interest.applicant.avatar_url"
                                :initials="interest.applicant.initials"
                                :name="interest.applicant.name"
                                size="sm"
                            />

                            <div class="min-w-0 flex-1">
                                <Link
                                    :href="interest.applicant.profile_url"
                                    class="inline-block py-1.5 font-medium text-ink hover:text-brand-800 hover:underline"
                                >
                                    {{ interest.applicant.name }}
                                </Link>
                            </div>

                            <span
                                :class="[
                                    'pill shrink-0',
                                    interestStatusClasses[interest.status] ?? interestStatusClasses.pending,
                                ]"
                            >
                                {{ interestStatusLabels[interest.status] ?? interest.status }}
                            </span>
                        </li>
                    </ul>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
