<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PostTripButton from '@/Components/PostTripButton.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import TourPlanCard from '@/Pages/TourPlans/Partials/TourPlanCard.vue';
import BusBookingRow from '@/Pages/BusServices/Partials/BusBookingRow.vue';
import { interestStatusClasses, interestStatusLabels } from '@/Composables/interestStatus';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    myTrips: {
        type: Array,
        default: () => [],
    },
    interestsSent: {
        type: Array,
        default: () => [],
    },
    interestsReceived: {
        type: Array,
        default: () => [],
    },
    bookings: {
        type: Array,
        default: () => [],
    },
    guideRequests: {
        type: Array,
        default: () => [],
    },
});

const pendingReceived = computed(() =>
    props.interestsReceived.filter((interest) => interest.status === 'pending'),
);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Dashboard"
                description="Your trips, your applications and the people waiting to join you."
                width="max-w-6xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <!-- The three numbers that matter, up top. The one that
                     needs the traveller's attention is the coloured one,
                     so the eye lands on it first. -->
                <div class="grid grid-cols-3 gap-2 sm:gap-4">
                    <div class="card px-3 py-3 sm:px-5 sm:py-4">
                        <p class="text-[13px] font-medium leading-tight text-ink-muted">
                            Trips posted
                        </p>
                        <p class="mt-1 text-2xl font-bold text-ink">
                            {{ myTrips.length }}
                        </p>
                    </div>

                    <div
                        class="card px-3 py-3 sm:px-5 sm:py-4"
                        :class="pendingReceived.length > 0 ? 'border-brand-100 bg-brand-50' : ''"
                    >
                        <p class="text-[13px] font-medium leading-tight text-ink-muted">
                            Waiting on you
                        </p>
                        <p
                            class="mt-1 text-2xl font-bold"
                            :class="pendingReceived.length > 0 ? 'text-brand-700' : 'text-ink'"
                        >
                            {{ pendingReceived.length }}
                        </p>
                    </div>

                    <div class="card px-3 py-3 sm:px-5 sm:py-4">
                        <p class="text-[13px] font-medium leading-tight text-ink-muted">
                            Applications sent
                        </p>
                        <p class="mt-1 text-2xl font-bold text-ink">
                            {{ interestsSent.length }}
                        </p>
                    </div>
                </div>

                <section>
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <h3 class="section-title text-lg">My trips</h3>

                        <PostTripButton />
                    </div>

                    <EmptyState
                        v-if="myTrips.length === 0"
                        class="mt-4"
                        title="You haven't posted a trip yet"
                        description="Plan one and let travellers apply to join."
                    >
                        <Link :href="route('tours.create')" class="btn-primary">
                            Post your first trip
                        </Link>
                    </EmptyState>

                    <div
                        v-else
                        class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <TourPlanCard
                            v-for="trip in myTrips"
                            :key="trip.id"
                            :trip="trip"
                        />
                    </div>
                </section>

                <!-- The buses this traveller is planning to take. -->
                <section>
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <h3 class="section-title text-lg">Bus bookings</h3>

                        <Link
                            :href="route('buses.index')"
                            class="inline-flex min-h-[2rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                        >
                            Find a bus
                        </Link>
                    </div>

                    <EmptyState
                        v-if="bookings.length === 0"
                        class="mt-4"
                        title="No buses saved yet"
                        description="Save a service from the bus catalogue and it stays here, with a link to the operator's own booking site."
                    >
                        <Link :href="route('buses.index')" class="btn-primary">
                            Browse bus services
                        </Link>
                    </EmptyState>

                    <ul
                        v-else
                        class="mt-4 space-y-3"
                    >
                        <BusBookingRow
                            v-for="booking in bookings"
                            :key="booking.id"
                            :booking="booking"
                        />
                    </ul>
                </section>

                <!-- The guides this traveller has asked. -->
                <section>
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <h3 class="section-title text-lg">Your guide requests</h3>

                        <Link
                            :href="route('guides.requests.index')"
                            class="inline-flex min-h-[2rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                        >
                            See them all
                        </Link>
                    </div>

                    <EmptyState
                        v-if="guideRequests.length === 0"
                        class="mt-4"
                        title="You haven't asked a guide yet"
                        description="Ask a local guide to show you around. A request is not a booking — nothing is charged and nothing is reserved."
                    >
                        <Link :href="route('guides.index')" class="btn-primary">
                            Find a guide
                        </Link>
                    </EmptyState>

                    <ul
                        v-else
                        class="mt-4 divide-y divide-line overflow-hidden rounded-card bg-surface-card shadow-card"
                    >
                        <li
                            v-for="request in guideRequests"
                            :key="request.id"
                            class="flex flex-wrap items-center gap-4 p-4"
                        >
                            <div class="min-w-0 flex-1">
                                <Link
                                    :href="route('guides.show', request.guide?.slug)"
                                    class="block py-1 font-medium text-ink hover:text-brand-800 hover:underline"
                                >
                                    {{ request.guide?.name ?? 'A guide' }}
                                </Link>

                                <p class="text-xs text-ink-muted">
                                    <template v-if="request.service">
                                        {{ request.service }}
                                    </template>

                                    <template v-if="request.travel_date">
                                        · {{ request.travel_date }}
                                    </template>
                                </p>
                            </div>

                            <span
                                :class="[
                                    'pill shrink-0',
                                    request.status === 'accepted'
                                        ? 'bg-success-50 text-success-700 ring-success-100'
                                        : request.status === 'requested'
                                          ? 'bg-amber-50 text-amber-700 ring-amber-100'
                                          : request.status === 'declined'
                                            ? 'bg-danger-50 text-danger-700 ring-danger-100'
                                            : 'bg-surface-sunken text-ink-muted ring-line',
                                ]"
                            >
                                {{ request.status_label }}
                            </span>
                        </li>
                    </ul>
                </section>

                <!-- Applications waiting for an answer. -->
                <section
                    v-if="pendingReceived.length > 0"
                >                    <h3 class="section-title text-lg">
                        People waiting to join your trips
                    </h3>

                    <ul class="mt-4 divide-y divide-line overflow-hidden rounded-card bg-surface-card shadow-card">
                        <li
                            v-for="interest in pendingReceived"
                            :key="interest.id"
                            class="flex flex-wrap items-center gap-4 p-4"
                        >
                            <UserAvatar
                                :url="interest.applicant.avatar_url"
                                :initials="interest.applicant.initials"
                                :name="interest.applicant.name"
                                size="sm"
                            />

                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-ink">
                                    {{ interest.applicant.name }}
                                    <span class="font-normal text-ink-muted">
                                        wants to join
                                    </span>
                                </p>

                                <Link
                                    :href="route('tours.show', interest.trip.slug)"
                                    class="inline-flex min-h-[2rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                                >
                                    {{ interest.trip.title }}
                                </Link>

                                <p
                                    v-if="interest.message"
                                    class="mt-1 text-sm text-ink-muted"
                                >
                                    {{ interest.message }}
                                </p>
                            </div>

                            <Link
                                :href="route('interests.index', interest.trip.slug)"
                                class="btn-primary px-3"
                            >
                                Review
                            </Link>
                        </li>
                    </ul>
                </section>

                <div class="grid gap-8 lg:grid-cols-2">
                    <!-- Applications this user sent. -->
                    <section>
                        <h3 class="section-title text-lg">
                            Applications you sent
                        </h3>

                        <EmptyState
                            v-if="interestsSent.length === 0"
                            class="mt-4"
                            title="You haven't applied to join any trips yet"
                        >
                            <Link
                                :href="route('tours.index')"
                                class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                            >
                                Browse trips
                            </Link>
                        </EmptyState>

                        <ul
                            v-else
                            class="mt-4 divide-y divide-line overflow-hidden rounded-card bg-surface-card shadow-card"
                        >
                            <li
                                v-for="interest in interestsSent"
                                :key="interest.id"
                                class="flex items-center gap-4 p-4"
                            >
                                <div class="min-w-0 flex-1">
                                    <Link
                                        :href="route('tours.show', interest.trip.slug)"
                                        class="inline-block py-1 font-medium text-ink hover:text-brand-800 hover:underline"
                                    >
                                        {{ interest.trip.title }}
                                    </Link>

                                    <p class="text-xs text-ink-muted">
                                        Applied for {{ interest.trip.start_date }}
                                    </p>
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
                    </section>

                    <!-- Applications to this user's trips. -->
                    <section>
                        <h3 class="section-title text-lg">
                            Applications to your trips
                        </h3>

                        <EmptyState
                            v-if="interestsReceived.length === 0"
                            class="mt-4"
                            title="Nobody has applied to your trips yet"
                        />

                        <ul
                            v-else
                            class="mt-4 divide-y divide-line overflow-hidden rounded-card bg-surface-card shadow-card"
                        >
                            <li
                                v-for="interest in interestsReceived"
                                :key="interest.id"
                                class="flex items-center gap-4 p-4"
                            >
                                <UserAvatar
                                    :url="interest.applicant.avatar_url"
                                    :initials="interest.applicant.initials"
                                    :name="interest.applicant.name"
                                    size="sm"
                                />

                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-ink">
                                        {{ interest.applicant.name }}
                                    </p>

                                    <Link
                                        :href="route('tours.show', interest.trip.slug)"
                                        class="inline-flex min-h-[2rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                                    >
                                        {{ interest.trip.title }}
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
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
