<script setup>
import Card from '@/Components/Card.vue';
import DangerButton from '@/Components/DangerButton.vue';
import Lightbox from '@/Components/Lightbox.vue';
import Modal from '@/Components/Modal.vue';
import PublicNav from '@/Components/PublicNav.vue';
import ReportDialog from '@/Components/ReportDialog.vue';
import StatPill from '@/Components/StatPill.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import AvatarStack from '@/Components/AvatarStack.vue';
import ApplyModal from '@/Pages/TourPlans/Partials/ApplyModal.vue';
import PlannerManager from '@/Pages/TourPlans/Partials/PlannerManager.vue';
import TripChecklist from '@/Pages/TourPlans/Partials/TripChecklist.vue';
import TripCover from '@/Pages/TourPlans/Partials/TripCover.vue';
import TripItinerary from '@/Pages/TourPlans/Partials/TripItinerary.vue';
import TripPlaces from '@/Pages/TourPlans/Partials/TripPlaces.vue';
import TripAccommodations from '@/Pages/TourPlans/Partials/TripAccommodations.vue';
import TripTasks from '@/Pages/TourPlans/Partials/TripTasks.vue';
import PollComposer from '@/Pages/TourPlans/Partials/PollComposer.vue';
import TripPolls from '@/Pages/TourPlans/Partials/TripPolls.vue';
import TripSafety from '@/Pages/TourPlans/Partials/TripSafety.vue';
import TripCompletion from '@/Pages/TourPlans/Partials/TripCompletion.vue';
import { statusClasses, statusLabels } from '@/Composables/tourStatus';
import { useTourFormatting } from '@/Composables/useTourFormatting';
import { useTripChannel } from '@/Composables/useTripChannel';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    tour: {
        type: Object,
        required: true,
    },
    can_edit: {
        type: Boolean,
        default: false,
    },
    members: {
        type: Array,
        default: () => [],
    },
    pending_count: {
        type: Number,
        default: 0,
    },
    my_interest: {
        type: Object,
        default: null,
    },
    can_apply: {
        type: Boolean,
        default: false,
    },
    is_logged_in: {
        type: Boolean,
        default: false,
    },
    photos: {
        type: Array,
        default: () => [],
    },
    checklist: {
        type: Array,
        default: () => [],
    },
    itinerary: {
        type: Array,
        default: () => [],
    },
    places: {
        type: Array,
        default: () => [],
    },
    // The places the group is considering staying at. A shortlist is
    // **not** a booking.
    accommodations: {
        type: Array,
        default: () => [],
    },
    tasks: {
        type: Array,
        default: () => [],
    },
    planners: {
        type: Array,
        default: () => [],
    },
    polls: {
        type: Array,
        default: () => [],
    },
    // Closing the trip off: whether it is finished, and for a planner,
    // the people they may confirm as having travelled.
    completion: {
        type: Object,
        default: () => ({
            is_complete: false,
            completed_at: null,
            has_started: false,
            can_complete: false,
            travellers: [],
            travelled_count: 0,
        }),
    },
    // Whether the reader may tick the checklist and claim a job.
    can_participate: {
        type: Boolean,
        default: false,
    },
    // Whether the reader may report this trip. The planner made the
    // trip, so they have no reason to report it to a moderator.
    can_report: {
        type: Boolean,
        default: false,
    },
    // Whether the reader may edit the trip. Only a planner may add a
    // place to the trip's list.
    can_edit: {
        type: Boolean,
        default: false,
    },
    // The safety panel's data — the people who may be told, the
    // emergency numbers, the reader's own share and the shares they
    // have been chosen to see.
    safety: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const confirmDelete = ref(false);
const showApply = ref(false);

// The report dialog for the trip.
const showReport = ref(false);

// The composer for a question put to the group.
const showPollComposer = ref(false);

// The gallery viewer.
const showGallery = ref(false);
const galleryIndex = ref(0);

function openGallery(index) {
    galleryIndex.value = index;
    showGallery.value = true;
}

// The board lives in the browser too, so a tick appears for everyone
// without a refresh.
const liveChecklist = ref([...props.checklist]);
const liveTasks = ref([...props.tasks]);
const livePolls = ref([...props.polls]);

// The person who taps the tick is not sent the broadcast — it goes to
// the others in the room — so their own board would sit unchanged
// until they reloaded. The response to their own tap comes back as
// fresh props, so the board follows them.
watch(
    () => props.checklist,
    (next) => {
        liveChecklist.value = [...next];
    },
);

watch(
    () => props.tasks,
    (next) => {
        liveTasks.value = [...next];
    },
);

watch(
    () => props.polls,
    (next) => {
        livePolls.value = [...next];
    },
);

useTripChannel(props.tour.id, (payload) => {
    if (payload.section === 'checklist') {
        liveChecklist.value = payload.payload;
    }

    if (payload.section === 'tasks') {
        liveTasks.value = payload.payload;
    }

    if (payload.section === 'polls') {
        livePolls.value = payload.payload;
    }
});

const { dateRange, duration, budget, groupSize, seatsLeft, seatsLabel } = useTourFormatting(props.tour);

// The counts that sit under the title — how many seats are left, how far
// along the packing is and how many jobs are still open.
const checklistDone = computed(
    () => liveChecklist.value.filter((item) => item.is_done).length,
);

const openTasks = computed(
    () => liveTasks.value.filter((task) => ! task.is_done).length,
);

const hasMembers = computed(() => props.members.length > 0);

// Everyone going: the planners and the accepted travellers.
const everyone = computed(() => [...props.planners, ...props.members]);

const tripSummary = computed(() => {
    const parts = [props.tour.destination, dateRange.value, budget.value].filter(Boolean);
    return `${props.tour.title} — ${parts.join(' · ')}`;
});

const tripUrl = computed(() => window.location.href);

function deleteTrip() {
    router.delete(route('tours.destroy', props.tour.slug), {
        preserveScroll: true,
    });
}

function withdraw() {
    router.delete(route('interests.destroy', props.my_interest.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="tour.title">
        <meta
            name="description"
            :content="tripSummary"
        >

        <meta
            property="og:title"
            :content="tour.title"
        >

        <meta
            property="og:description"
            :content="tripSummary"
        >

        <meta
            property="og:type"
            content="website"
        >

        <meta
            property="og:url"
            :content="tripUrl"
        >

        <meta
            v-if="tour.cover_url"
            property="og:image"
            :content="tour.cover_url"
        >

        <meta
            name="twitter:card"
            content="summary_large_image"
        >

        <meta
            v-if="tour.cover_url"
            name="twitter:image"
            :content="tour.cover_url"
        >
    </Head>

    <div class="min-h-screen bg-surface-page">
        <PublicNav>
            <template #links>
                <Link
                    :href="route('tours.index')"
                    class="inline-flex min-h-[2.5rem] items-center px-2 text-ink-muted hover:text-ink"
                >
                    <span class="sm:hidden">Trips</span>
                    <span class="hidden sm:inline">Browse trips</span>
                </Link>
            </template>
        </PublicNav>

        <main class="py-0 sm:py-5">
            <div class="mx-auto max-w-4xl space-y-3 sm:space-y-4 sm:px-4 lg:px-6">
                <div class="overflow-hidden bg-surface-card shadow-card sm:rounded-card">
                    <TripCover
                        :cover-url="tour.cover_url"
                        :alt="tour.title"
                        :placeholder="tour.destination"
                    />

                    <div class="p-4 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <span
                                    :class="[
                                        'pill',
                                        statusClasses[tour.status] ?? statusClasses.closed,
                                    ]"
                                >
                                    {{ statusLabels[tour.status] ?? tour.status }}
                                </span>

                                <h1 class="mt-3 text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                                    {{ tour.title }}
                                </h1>

                                <p class="mt-1.5 text-sm text-ink-muted">
                                    {{ tour.destination }}
                                    <template v-if="tour.departure_from">
                                        · departing from {{ tour.departure_from }}
                                    </template>
                                </p>

                                <!-- The counts that matter at a glance. -->
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <StatPill
                                        :value="seatsLeft"
                                        :label="seatsLeft === 1 ? 'seat' : 'seats'"
                                        :highlight="seatsLeft > 0 && seatsLeft <= 2"
                                    />

                                    <StatPill
                                        v-if="liveChecklist.length"
                                        :value="`${checklistDone}/${liveChecklist.length}`"
                                        label="packed"
                                    />

                                    <StatPill
                                        v-if="liveTasks.length"
                                        :value="openTasks"
                                        :label="openTasks === 1 ? 'job left' : 'jobs left'"
                                        :highlight="openTasks > 0 && openTasks <= 2"
                                    />
                                </div>
                            </div>

                            <div
                                v-if="can_edit"
                                class="flex shrink-0 items-center gap-3"
                            >
                                <Link :href="route('tours.edit', tour.slug)" class="btn-secondary">
                                    Edit
                                </Link>

                                <button
                                    type="button"
                                    class="inline-flex min-h-[2.5rem] items-center px-1 text-sm text-danger-600 underline-offset-2 hover:text-danger-700 hover:underline"
                                    @click="confirmDelete = true"
                                >
                                    Delete
                                </button>
                            </div>

                            <!-- Reporting the trip. The planner made it,
                                 so the button is only offered to the
                                 other people reading it. -->
                            <div
                                v-else-if="can_report"
                                class="flex shrink-0 items-center gap-3"
                            >
                                <button
                                    type="button"
                                    class="inline-flex min-h-[2.5rem] items-center px-1 text-sm text-ink-muted underline-offset-2 hover:text-ink hover:underline"
                                    @click="showReport = true"
                                >
                                    Report this trip
                                </button>
                            </div>
                        </div>

                        <dl class="mt-6 grid gap-4 border-t border-line pt-6 sm:grid-cols-3">
                            <div class="rounded-lg bg-surface-sunken px-4 py-3">
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                    Dates
                                </dt>
                                <dd class="mt-1 text-sm font-medium text-ink">
                                    {{ dateRange }}
                                </dd>
                                <dd class="text-xs text-ink-muted">
                                    {{ duration }}
                                </dd>
                            </div>

                            <div class="rounded-lg bg-surface-sunken px-4 py-3">
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                    Budget
                                </dt>
                                <dd class="mt-1 text-sm font-medium text-ink">
                                    {{ budget }}
                                </dd>
                            </div>

                            <div class="rounded-lg bg-surface-sunken px-4 py-3">
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                    Group size
                                </dt>
                                <dd class="mt-1 text-sm font-medium text-ink">
                                    {{ groupSize }}
                                </dd>
                                <dd
                                    class="text-xs"
                                    :class="seatsLeft === 0 ? 'font-medium text-danger-600' : 'text-ink-muted'"
                                >
                                    {{ seatsLabel }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- The gallery. -->
                <Card v-if="photos.length">
                    <h2 class="section-title">Photos</h2>

                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <button
                            v-for="(photo, index) in photos"
                            :key="photo.id"
                            type="button"
                            class="overflow-hidden rounded-lg border border-line bg-surface-sunken"
                            :aria-label="`Open photo ${index + 1}`"
                            @click="openGallery(index)"
                        >
                            <img
                                :src="photo.url"
                                alt=""
                                class="photo-tile"
                                loading="lazy"
                            >
                        </button>
                    </div>
                </Card>

                <!-- Closing the trip off, and the record it leaves. -->
                <TripCompletion
                    :tour-slug="tour.slug"
                    :completion="completion"
                />

                <!-- The plan. -->
                <TripItinerary :days="itinerary" />

                <!-- The full itinerary, with the stops in each day and the
                     budget the group expects. -->
                <Card v-if="can_participate">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="section-title">Itinerary and budget</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                The stops in each day, what the group expects to
                                spend, and the notes on the plan.
                            </p>
                        </div>

                        <Link
                            :href="route('tours.itinerary.index', tour.slug)"
                            class="btn-secondary"
                        >
                            Open the plan
                        </Link>
                    </div>
                </Card>

                <TripPlaces
                    :places="places"
                    :can-edit="can_edit"
                    :tour-slug="tour.slug"
                />

                <!-- Where the group is thinking of staying. A shortlist,
                     not a booking. -->
                <TripAccommodations
                    :accommodations="accommodations"
                    :can-edit="can_edit"
                    :tour-id="tour.id"
                    :tour-slug="tour.slug"
                />

                <!-- The trip on a map, and the weather where it is
                     going. Both fail quietly — a trip with no place
                     that has a position still shows everything else. -->
                <Card>
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="section-title">Map and weather</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                Where the places on this trip are, and what the weather is
                                like where the trip is going.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                :href="route('weather.show', { destination: tour.destination })"
                                class="btn-secondary"
                            >
                                Weather
                            </Link>
                            <Link
                                :href="route('tours.map.show', tour.slug)"
                                class="btn-secondary"
                            >
                                Open the map
                            </Link>
                        </div>
                    </div>
                </Card>

                <!-- The trip's shared money. Only the people on the trip
                     may open it, so the link is for them. -->
                <Card v-if="can_participate">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="section-title">Expenses</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                What the trip has spent, who paid, and what
                                is left to settle.
                            </p>
                        </div>

                        <Link
                            :href="route('tours.expenses.index', tour.slug)"
                            class="btn-secondary"
                        >
                            Open expenses
                        </Link>
                    </div>
                </Card>

                <!-- The trip's private vault. The files are on the
                     server's private disk, so they have no public
                     address — only the people on the trip may open
                     them. -->
                <Card v-if="can_participate">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="section-title">Documents</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                The trip's tickets, bookings and
                                confirmations, kept for the people on
                                it.
                            </p>
                        </div>

                        <Link
                            :href="route('tours.documents.index', tour.slug)"
                            class="btn-secondary"
                        >
                            Open the vault
                        </Link>
                    </div>
                </Card>

                <!-- The board. Anything on the trip can be ticked off. -->
                <TripChecklist
                    :items="liveChecklist"
                    :tour-slug="tour.slug"
                    :can-participate="can_participate"
                />

                <TripTasks
                    :tasks="liveTasks"
                    :tour-slug="tour.slug"
                    :can-participate="can_participate"
                    :current-user-id="currentUserId"
                />

                <!-- The questions put to the group. -->
                <TripPolls
                    :polls="livePolls"
                    :tour-slug="tour.slug"
                    :can-participate="can_participate"
                    :can-edit="can_edit"
                    :current-user-id="currentUserId"
                />

                <!-- The button that opens the composer. -->
                <Card v-if="can_edit">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="section-title">Ask the group</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                Put a question to everybody on the trip — where
                                to go, which bus, which house — and close it
                                when the group has decided.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="btn-primary"
                            @click="showPollComposer = true"
                        >
                            Ask a question
                        </button>
                    </div>
                </Card>

                <!-- The safety panel. The emergency numbers are shown to
                     everybody — the last thing a traveller should have to
                     do in a strange place is sign in. -->
                <TripSafety
                    :tour="tour"
                    :can-participate="can_participate"
                    :people="safety.people ?? []"
                    :resources="safety.resources ?? {}"
                    :my-share="safety.my_share ?? null"
                    :visible-shares="safety.visible_shares ?? []"
                    :checkins="safety.checkins ?? []"
                    :alerts="safety.alerts ?? []"
                />

                <Card>
                    <h2 class="section-title">About this trip</h2>

                    <p
                        v-if="tour.description"
                        class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink-muted"
                    >
                        {{ tour.description }}
                    </p>
                    <p v-else class="mt-3 text-sm italic text-ink-faint">
                        The planner hasn't written anything about this trip yet.
                    </p>
                </Card>

                <Card>
                    <h2 class="section-title">Planner</h2>

                    <div class="mt-4 flex items-center gap-4">
                        <UserAvatar
                            :url="tour.planner.avatar_url"
                            :initials="tour.planner.initials"
                            :name="tour.planner.name"
                            size="lg"
                        />

                        <div class="min-w-0">
                            <Link
                                :href="route('profile.show', tour.planner.uuid)"
                                class="inline-block py-1 font-medium text-ink hover:text-brand-800 hover:underline"
                            >
                                {{ tour.planner.name }}
                            </Link>

                            <p
                                v-if="tour.planner.city"
                                class="text-sm text-ink-muted"
                            >
                                {{ tour.planner.city }}
                            </p>

                            <p
                                v-if="tour.planner.bio"
                                class="mt-1 text-sm text-ink-muted"
                            >
                                {{ tour.planner.bio }}
                            </p>
                        </div>
                    </div>
                </Card>

                <!-- The travellers who have been accepted onto the trip. -->
                <Card v-if="hasMembers">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="section-title">Who's joining</h2>

                        <AvatarStack :people="everyone" />
                    </div>

                    <ul class="mt-4 grid gap-4 sm:grid-cols-2">
                        <li
                            v-for="member in members"
                            :key="member.id"
                            class="flex items-center gap-3"
                        >
                            <UserAvatar
                                :url="member.avatar_url"
                                :initials="member.initials"
                                :name="member.name"
                                size="sm"
                            />

                            <div class="min-w-0">
                                <Link
                                    :href="member.profile_url"
                                    class="inline-block py-1.5 text-sm font-medium text-ink hover:text-brand-800 hover:underline"
                                >
                                    {{ member.name }}
                                </Link>

                                <p
                                    v-if="member.city"
                                    class="truncate text-xs text-ink-muted"
                                >
                                    {{ member.city }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </Card>

                <!-- Who is helping to plan this trip. The planner's own
                     view, so it is not shown to everybody. -->
                <PlannerManager
                    v-if="can_edit"
                    :tour="tour"
                    :planners="planners"
                />

                <!-- Applying to join. -->
                <Card>
                    <div
                        v-if="can_edit"
                        class="flex flex-wrap items-center justify-between gap-4"
                    >
                        <div>
                            <h2 class="section-title">Applicants</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                <template v-if="pending_count === 0">
                                    No one is waiting to hear from you.
                                </template>

                                <template v-else>
                                    {{ pending_count }}
                                    {{ pending_count === 1 ? 'person is' : 'people are' }}
                                    waiting for your answer.
                                </template>
                            </p>
                        </div>

                        <Link
                            :href="route('interests.index', tour.slug)"
                            class="btn-primary"
                        >
                            Review applicants
                        </Link>
                    </div>

                    <template v-else-if="my_interest">
                        <h2 class="section-title">Your application</h2>

                        <p class="mt-2 text-sm text-ink-muted">
                            <template v-if="my_interest.status === 'pending'">
                                You have applied. The planner will get back to you.
                            </template>

                            <template v-else-if="my_interest.status === 'accepted'">
                                You are on this trip. The group chat is in
                                your inbox.
                            </template>

                            <template v-else>
                                Your application was not accepted this time.
                            </template>
                        </p>

                        <button
                            v-if="my_interest.status === 'pending'"
                            type="button"
                            class="mt-2 inline-flex min-h-[2.5rem] items-center text-sm text-danger-600 underline-offset-2 hover:text-danger-700 hover:underline"
                            @click="withdraw"
                        >
                            Withdraw my application
                        </button>
                    </template>

                    <template v-else-if="is_logged_in">
                        <h2 class="section-title">Want to join?</h2>

                        <p class="mt-2 text-sm text-ink-muted">
                            <template v-if="can_apply">
                                Send the planner a short message and they will
                                let you know whether there is a place.
                            </template>

                            <template v-else-if="tour.status !== 'open'">
                                This trip is not taking applicants right now.
                            </template>

                            <template v-else>
                                This trip is already full.
                            </template>
                        </p>

                        <button
                            v-if="can_apply"
                            type="button"
                            class="btn-primary mt-4"
                            @click="showApply = true"
                        >
                            Apply to join
                        </button>
                    </template>

                    <template v-else>
                        <h2 class="section-title">Want to join?</h2>

                        <p class="mt-2 text-sm text-ink-muted">
                            Log in or
                            <Link
                                :href="route('login')"
                                class="inline-flex min-h-[2rem] items-center font-medium text-brand-700 hover:text-brand-800 hover:underline"
                            >
                                create an account
                            </Link>
                            to apply to this trip.
                        </p>
                    </template>
                </Card>
            </div>
        </main>

        <ApplyModal
            :show="showApply"
            :trip-slug="tour.slug"
            @close="showApply = false"
        />

        <PollComposer
            :show="showPollComposer"
            :tour-slug="tour.slug"
            @close="showPollComposer = false"
        />

        <Lightbox
            :show="showGallery"
            :photos="photos"
            :start-index="galleryIndex"
            @close="showGallery = false"
        />

        <Modal
            :show="confirmDelete"
            max-width="md"
            @close="confirmDelete = false"
        >
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">
                    Delete this trip?
                </h2>

                <p class="mt-2 text-sm text-ink-muted">
                    "{{ tour.title }}" will be removed. Anyone who applied
                    will lose their place on it.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="confirmDelete = false"
                    >
                        Cancel
                    </button>

                    <DangerButton @click="deleteTrip">
                        Delete trip
                    </DangerButton>
                </div>
            </div>
        </Modal>

        <!-- Reporting the trip to a moderator. -->
        <ReportDialog
            :show="showReport"
            subject-key="tour_plan_id"
            :subject-id="tour.id"
            :subject-name="tour.title"
            @close="showReport = false"
        />
    </div>
</template>
