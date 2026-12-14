<script setup>
import EmergencyNumbersPanel from '@/Components/EmergencyNumbersPanel.vue';
import Modal from '@/Components/Modal.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    tour: {
        type: Object,
        required: true,
    },
    // Whether the reader is on the trip. The safety tools are only
    // offered to the people actually going.
    canParticipate: {
        type: Boolean,
        default: false,
    },
    // The people on the trip — the only ones who may be told where
    // somebody is, or told that somebody needs help.
    people: {
        type: Array,
        default: () => [],
    },
    // The emergency numbers for the trip's destination.
    resources: {
        type: Object,
        default: () => ({}),
    },
    // The reader's own share, if they have one running.
    myShare: {
        type: Object,
        default: null,
    },
    // The shares the reader has been chosen to see.
    visibleShares: {
        type: Array,
        default: () => [],
    },
    // The latest check-in of each person on the trip.
    checkins: {
        type: Array,
        default: () => [],
    },
    // The help alerts that have been raised on this trip.
    alerts: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const emit = defineEmits(['share-changed', 'checkin-recorded']);

// ---- The check-in -----------------------------------------------------

const checkinStatus = ref('');
const checkinNote = ref('');
const checkinBusy = ref(false);
const checkinError = ref('');

/**
 * Record a check-in.
 *
 * The three answers are on the page rather than hidden behind a menu,
 * because the middle one — "I have a problem" — is the one that needs
 * to be one tap away from the other two.
 */
function recordCheckin(status) {
    if (checkinBusy.value) {
        return;
    }

    checkinBusy.value = true;
    checkinError.value = '';

    router.post(
        route('tours.checkins.store', props.tour.slug),
        {
            status,
            note: checkinNote.value || null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                checkinNote.value = '';
                emit('checkin-recorded');
            },
            onError: (errors) => {
                checkinError.value = errors.status ?? 'The check-in could not be saved.';
            },
            onFinish: () => {
                checkinBusy.value = false;
            },
        },
    );
}

// ---- The location share -----------------------------------------------

const showShare = ref(false);
const shareBusy = ref(false);
const shareError = ref('');
const shareRefused = ref('');
const duration = ref(30);
const recipients = ref([]);
const sharePosition = ref(null);

/**
 * The durations the traveller may pick.
 *
 * These are the same list the server accepts. The browser does not get
 * to invent one — the server checks the value against its own list and
 * refuses anything longer than twelve hours.
 */
const durations = [
    { minutes: 15, label: '15 minutes' },
    { minutes: 30, label: '30 minutes' },
    { minutes: 60, label: '1 hour' },
    { minutes: 180, label: '3 hours' },
    { minutes: 360, label: '6 hours' },
    { minutes: 720, label: '12 hours' },
];

/**
 * The traveller's own share.
 *
 * The component keeps its own copy, because the page's props only
 * change when the whole page is re-rendered — and starting or stopping
 * a share is a small action that must show its result immediately,
 * not on the next navigation.
 *
 * The server is the one that says whether a share is running — it holds
 * the expiry, so the browser never decides that a share has ended.
 */
const localShare = ref(props.myShare);

/**
 * How long the share has left, counted down in the browser.
 *
 * This is only a display. The server enforces the real expiry, and the
 * count reaching zero does not make the share readable to anybody —
 * the server stops serving it at that moment.
 */
const secondsLeft = ref(props.myShare?.seconds_remaining ?? 0);

// The page's props catch up with what the server says.
watch(
    () => props.myShare,
    (next) => {
        localShare.value = next;
        secondsLeft.value = next?.seconds_remaining ?? 0;
    },
);

/**
 * The share the traveller is running right now.
 */
const activeShare = computed(() => {
    if (! localShare.value) {
        return null;
    }

    if (! localShare.value.is_active) {
        return null;
    }

    return localShare.value;
});

let ticker = null;

onMounted(() => {
    ticker = setInterval(() => {
        if (secondsLeft.value > 0) {
            secondsLeft.value -= 1;
        }
    }, 1000);
});

onBeforeUnmount(() => {
    if (ticker) {
        clearInterval(ticker);
        ticker = null;
    }
});

const remainingLabel = computed(() => {
    const total = Math.max(0, secondsLeft.value);
    const minutes = Math.floor(total / 60);
    const seconds = total % 60;

    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);

        return `${hours}h ${minutes % 60}m left`;
    }

    if (minutes > 0) {
        return `${minutes}m ${String(seconds).padStart(2, '0')}s left`;
    }

    return `${seconds}s left`;
});

/**
 * Ask the browser where the traveller is.
 *
 * **If the permission is refused or the device has no way to know, the
 * traveller is told what to do instead** — the share is not started and
 * the fallback is spelled out. A safety feature that silently fails is
 * worse than one that says it cannot.
 */
function requestPosition() {
    shareRefused.value = '';

    if (! navigator.geolocation) {
        shareRefused.value =
            'This browser cannot share a location. You can still tell the people on your trip where you are by writing it in the chat.';

        return;
    }

    shareBusy.value = true;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            sharePosition.value = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy_meters: Math.round(position.coords.accuracy ?? 0),
            };

            shareBusy.value = false;
        },
        () => {
            sharePosition.value = null;
            shareBusy.value = false;

            shareRefused.value =
                'Your browser would not share the location. You can allow it in the address bar and try again, or write where you are in the chat — the group will still know you are safe.';
        },
        {
            enableHighAccuracy: false,
            timeout: 10000,
            maximumAge: 60000,
        },
    );
}

function toggleRecipient(id) {
    recipients.value = recipients.value.includes(id)
        ? recipients.value.filter((value) => value !== id)
        : [...recipients.value, id];
}

function startShare() {
    if (shareBusy.value) {
        return;
    }

    if (! sharePosition.value) {
        requestPosition();

        return;
    }

    if (recipients.value.length === 0) {
        shareError.value = 'Choose at least one person on the trip to share with.';

        return;
    }

    shareError.value = '';
    shareBusy.value = true;

    router.post(
        route('tours.location.store', props.tour.slug),
        {
            ...sharePosition.value,
            duration: duration.value,
            recipients: recipients.value,
        },
        {
            preserveScroll: true,
            preserveState: true,
            // The server's answer is the truth about the share, so the
            // panel is set from it rather than from what the browser
            // believes it asked for.
            onSuccess: (page) => {
                shareBusy.value = false;
                showShare.value = false;
                sharePosition.value = null;
                recipients.value = [];

                // The server has re-rendered the trip page, so the
                // share in the props is the server's own view of it.
                const share = page.props.safety?.my_share ?? null;

                localShare.value = share;
                secondsLeft.value = share?.seconds_remaining ?? 0;

                emit('share-changed', share);
            },
            onError: (errors) => {
                shareBusy.value = false;
                shareError.value =
                    errors.duration ??
                    errors.recipients ??
                    errors.latitude ??
                    'The share could not be started.';
            },
        },
    );
}

function stopShare() {
    shareBusy.value = true;

    router.delete(
        route('tours.location.destroy', props.tour.slug),
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                shareBusy.value = false;

                const share = page.props.safety?.my_share ?? null;

                localShare.value = share;
                secondsLeft.value = share?.seconds_remaining ?? 0;

                emit('share-changed', share);
            },
            onFinish: () => {
                shareBusy.value = false;
            },
        },
    );
}

// ---- The help button ---------------------------------------------------

const showSos = ref(false);
const sosNote = ref('');
const sosBusy = ref(false);
const sosError = ref('');

function sendSos() {
    if (sosBusy.value) {
        return;
    }

    if (recipients.value.length === 0 && sosRecipients.value.length === 0) {
        sosError.value = 'Choose at least one person on the trip to tell.';

        return;
    }

    sosBusy.value = true;
    sosError.value = '';

    router.post(
        route('tours.sos.store', props.tour.slug),
        {
            note: sosNote.value || null,
            recipients: sosRecipients.value,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                sosBusy.value = false;
                showSos.value = false;
                sosNote.value = '';
                sosRecipients.value = [];
            },
            onError: (errors) => {
                sosBusy.value = false;
                sosError.value =
                    errors.recipients ?? 'The alert could not be sent.';
            },
        },
    );
}

// The people to tell. Kept apart from the share's list, because a
// share and an alert are different decisions.
const sosRecipients = ref([]);

function toggleSosRecipient(id) {
    sosRecipients.value = sosRecipients.value.includes(id)
        ? sosRecipients.value.filter((value) => value !== id)
        : [...sosRecipients.value, id];
}

/**
 * Whether the traveller has an alert of their own that is still
 * running.
 *
 * The check is on the alerts the server sent, which are the alerts on
 * this trip. The button to stand it down is only offered to the person
 * who pressed it.
 */
const hasOpenAlert = computed(() =>
    (props.alerts ?? []).some(
        (alert) => ! alert.is_resolved && alert.person?.id === currentUserId.value,
    ),
);

/**
 * Say that you are safe again.
 */
function standDown() {
    router.post(
        route('tours.sos.resolve', props.tour.slug),
        {},
        { preserveScroll: true, preserveState: true },
    );
}

// ---- The check-in board -------------------------------------------------

/**
 * The latest check-in of each person, keyed by their id.
 *
 * The server sends only the last check-in of each person, so this is
 * "who has said they are safe", not the story of when they said it.
 */
const checkinByUser = computed(() => {
    const map = {};

    props.checkins.forEach((checkin) => {
        map[checkin.user_id] = checkin;
    });

    return map;
});

const statusTone = {
    safe: 'bg-success-50 text-success-700',
    problem: 'bg-danger-50 text-danger-700',
    help: 'bg-danger-50 text-danger-700',
};
</script>

<template>
    <div class="space-y-6">
        <!-- The safety tools. Only the people on the trip get them. -->
        <div
            v-if="canParticipate"
            class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6"
        >
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="section-title">
                        Safety
                    </h2>

                    <p class="mt-1 text-sm text-ink-muted">
                        Check in, share where you are for a little while,
                        or tell the group you need help.
                    </p>
                </div>
            </div>

            <!-- ---- The check-in ---- -->
            <div class="mt-6 border-t border-line pt-6">
                <h3 class="text-sm font-semibold text-ink">
                    Did you get there?
                </h3>

                <p class="mt-1 text-sm text-ink-muted">
                    One tap. The group can see how you are doing.
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-success-100 bg-success-50 px-4 text-sm font-medium text-success-700 transition-opacity hover:opacity-80 disabled:opacity-50"
                        :disabled="checkinBusy"
                        @click="recordCheckin('safe')"
                    >
                        I am safe
                    </button>

                    <button
                        type="button"
                        class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-danger-100 bg-danger-50 px-4 text-sm font-medium text-danger-700 transition-opacity hover:opacity-80 disabled:opacity-50"
                        :disabled="checkinBusy"
                        @click="recordCheckin('problem')"
                    >
                        I have a problem
                    </button>

                    <button
                        type="button"
                        class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-danger-100 bg-danger-50 px-4 text-sm font-medium text-danger-700 transition-opacity hover:opacity-80 disabled:opacity-50"
                        :disabled="checkinBusy"
                        @click="recordCheckin('help')"
                    >
                        I need help
                    </button>
                </div>

                <p
                    v-if="checkinError"
                    class="mt-3 text-sm text-danger-600"
                >
                    {{ checkinError }}
                </p>

                <!-- Who has checked in. -->
                <div
                    v-if="checkins.length"
                    class="mt-5"
                >
                    <h4 class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                        The group's last check-in
                    </h4>

                    <ul class="mt-2 divide-y divide-line rounded-lg border border-line">
                        <li
                            v-for="checkin in checkins"
                            :key="checkin.id"
                            class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <UserAvatar
                                    :url="checkin.person?.avatar_url"
                                    :initials="checkin.person?.initials"
                                    :name="checkin.person?.name"
                                    size="sm"
                                />

                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-ink">
                                        {{ checkin.person?.name }}
                                    </p>

                                    <p class="text-xs text-ink-muted">
                                        {{ checkin.status_label }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium"
                                :class="statusTone[checkin.status] ?? 'bg-surface-sunken text-ink-muted'"
                            >
                                {{ checkin.status_label }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- ---- The location share ---- -->
            <div class="mt-6 border-t border-line pt-6">
                <h3 class="text-sm font-semibold text-ink">
                    Share where you are
                </h3>

                <p class="mt-1 text-sm text-ink-muted">
                    You choose who sees it and for how long. It stops on its
                    own, and you can stop it early. Nothing is tracked in
                    the background.
                </p>

                <!-- Running right now. The status is always visible,
                     and so is the way to stop it. -->
                <div
                    v-if="activeShare"
                    class="mt-4 rounded-lg border border-brand-100 bg-brand-50 p-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-brand-700">
                                Sharing with
                                {{ activeShare.recipients?.length ?? 0 }}
                                {{ (activeShare.recipients?.length ?? 0) === 1 ? 'person' : 'people' }}
                            </p>

                            <p class="mt-0.5 text-xs text-brand-700">
                                {{ remainingLabel }}
                            </p>
                        </div>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-brand-600 bg-white px-3.5 text-sm font-medium text-brand-700 transition-colors hover:bg-brand-50 disabled:opacity-50"
                            :disabled="shareBusy"
                            @click="stopShare"
                        >
                            {{ shareBusy ? 'Stopping…' : 'Stop sharing' }}
                        </button>
                    </div>

                    <p class="mt-3 text-xs text-brand-700">
                        The people you named:
                        {{ activeShare.recipients?.map((person) => person.name).join(', ') || 'nobody' }}.
                    </p>
                </div>

                <div v-else class="mt-4">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="showShare = true"
                    >
                        Share my location
                    </button>

                    <!-- The fallback, on the page as well as in the
                         dialog. A traveller who cannot share a position
                         must still be able to tell the group where they
                         are. -->
                    <p class="mt-3 rounded-lg border border-line bg-surface-sunken px-4 py-3 text-sm leading-relaxed text-ink-muted">
                        If your browser will not share the location, allow
                        it in the address bar and try again — or write
                        where you are in the chat. The group will still
                        know you are safe.
                    </p>

                    <p
                        v-if="shareRefused"
                        class="mt-2 text-sm text-ink-muted"
                    >
                        {{ shareRefused }}
                    </p>
                </div>

                <!-- The shares the reader has been chosen to see. -->
                <div
                    v-if="visibleShares.length"
                    class="mt-5"
                >
                    <h4 class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                        Sharing with you
                    </h4>

                    <ul class="mt-2 space-y-2">
                        <li
                            v-for="share in visibleShares"
                            :key="share.id"
                            class="rounded-lg border border-line px-4 py-3"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <UserAvatar
                                        :url="share.shared_by?.avatar_url"
                                        :initials="share.shared_by?.initials"
                                        :name="share.shared_by?.name"
                                        size="sm"
                                    />

                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink">
                                            {{ share.shared_by?.name }}
                                        </p>

                                        <p class="text-xs text-ink-muted">
                                            {{ share.place_label || 'Sharing their position' }}
                                        </p>
                                    </div>
                                </div>

                                <span class="shrink-0 text-xs text-ink-faint">
                                    {{ Math.ceil(share.seconds_remaining / 60) }} min left
                                </span>
                            </div>

                            <p class="mt-2 text-xs text-ink-faint">
                                <template v-if="share.accuracy_meters">
                                    Accurate to about
                                    {{ Math.round(share.accuracy_meters) }} metres.
                                </template>

                                <a
                                    :href="`https://www.openstreetmap.org/?mlat=${share.latitude}&mlon=${share.longitude}#map=15/${share.latitude}/${share.longitude}`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="ml-1 underline underline-offset-2 hover:text-ink"
                                >
                                    Open in a map
                                </a>
                            </p>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- ---- The help button ---- -->
            <div class="mt-6 border-t border-line pt-6">
                <h3 class="text-sm font-semibold text-ink">
                    Need help?
                </h3>

                <p class="mt-1 text-sm text-ink-muted">
                    Tell the people on this trip that you need help, and
                    send them your emergency contacts so they can call
                    somebody.
                </p>

                <!-- The truth, stated plainly. -->
                <p class="mt-3 rounded-lg border border-danger-100 bg-danger-50 px-4 py-3 text-sm leading-relaxed text-danger-700">
                    <span class="font-semibold">This does not call
                    anybody.</span>
                    No emergency service is contacted and no rescue is
                    sent. If you are in danger, call the emergency number
                    yourself — it is in the panel below.
                </p>

                <button
                    type="button"
                    class="btn-danger mt-4"
                    @click="showSos = true"
                >
                    Send a help alert
                </button>

                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <Link
                        :href="route('tours.sos.index', tour.slug)"
                        class="inline-flex min-h-[2.5rem] items-center text-sm text-ink-muted underline-offset-2 hover:text-ink hover:underline"
                    >
                        Open the help page
                    </Link>

                    <button
                        v-if="hasOpenAlert"
                        type="button"
                        class="inline-flex min-h-[2.5rem] items-center text-sm text-ink-muted underline-offset-2 hover:text-ink hover:underline"
                        @click="standDown"
                    >
                        Stand my alert down
                    </button>
                </div>
            </div>
        </div>

        <!-- The emergency numbers. These are shown to everybody, signed
             in or not, because the last thing a traveller should have to
             do in a strange place is sign in. -->
        <div class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6">
            <EmergencyNumbersPanel :resources="resources" compact />
        </div>

        <!-- Sharing a location. -->
        <Modal :show="showShare" max-width="md" @close="showShare = false">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">
                    Share where you are
                </h2>

                <p class="mt-2 text-sm text-ink-muted">
                    Your browser will ask permission to share your
                    position. You choose who sees it and for how long, and
                    you can stop it at any moment.
                </p>

                <!-- The position. -->
                <div class="mt-5">
                    <button
                        type="button"
                        class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-line px-4 text-sm font-medium text-ink transition-colors hover:bg-surface-sunken disabled:opacity-50"
                        :disabled="shareBusy"
                        @click="requestPosition"
                    >
                        <template v-if="shareBusy">
                            Asking your browser…
                        </template>

                        <template v-else-if="sharePosition">
                            Position ready — tap to get it again
                        </template>

                        <template v-else>
                            Get my position
                        </template>
                    </button>

                    <p
                        v-if="sharePosition"
                        class="mt-2 text-xs text-ink-muted"
                    >
                        Found, accurate to about
                        {{ sharePosition.accuracy_meters }} metres.
                    </p>

                    <!-- The fallback, said before the browser asks and
                         again if it refuses. A person who cannot share
                         a position must still be able to tell the
                         group where they are. -->
                    <p class="mt-3 rounded-lg border border-line bg-surface-sunken px-4 py-3 text-sm leading-relaxed text-ink-muted">
                        If your browser will not share the location, allow
                        it in the address bar and try again — or write
                        where you are in the chat. The group will still
                        know you are safe.
                    </p>

                    <p
                        v-if="shareRefused"
                        class="mt-2 text-sm text-ink-muted"
                    >
                        {{ shareRefused }}
                    </p>
                </div>

                <!-- Who sees it. -->
                <div class="mt-5">
                    <label class="block text-sm font-medium text-ink">
                        Who may see it?
                    </label>

                    <p class="mt-1 text-xs text-ink-muted">
                        Only the people on this trip. Being on the trip is
                        not enough — you pick who is told.
                    </p>

                    <ul class="mt-3 max-h-56 space-y-1 overflow-y-auto rounded-lg border border-line p-2">
                        <li
                            v-for="person in people"
                            :key="person.id"
                        >
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg p-2 transition-colors hover:bg-surface-sunken">
                                <input
                                    type="checkbox"
                                    :value="person.id"
                                    :checked="recipients.includes(person.id)"
                                    class="rounded border-line text-brand-600 focus:ring-brand-500"
                                    @change="toggleRecipient(person.id)"
                                >

                                <UserAvatar
                                    :url="person.avatar_url"
                                    :initials="person.initials"
                                    :name="person.name"
                                    size="sm"
                                />

                                <span class="text-sm text-ink">
                                    {{ person.name }}
                                </span>
                            </label>
                        </li>
                    </ul>
                </div>

                <!-- For how long. -->
                <div class="mt-5">
                    <label
                        for="share_duration"
                        class="block text-sm font-medium text-ink"
                    >
                        For how long?
                    </label>

                    <select
                        id="share_duration"
                        v-model="duration"
                        class="input mt-1.5"
                    >
                        <option
                            v-for="option in durations"
                            :key="option.minutes"
                            :value="option.minutes"
                        >
                            {{ option.label }}
                        </option>
                    </select>

                    <p class="hint">
                        The timer starts on the server, not on this page.
                        It stops by itself whether or not you come back to
                        close it.
                    </p>
                </div>

                <p
                    v-if="shareError"
                    class="mt-4 text-sm text-danger-600"
                >
                    {{ shareError }}
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="showShare = false"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="btn-primary"
                        :disabled="shareBusy"
                        @click="startShare"
                    >
                        {{ shareBusy ? 'Starting…' : 'Start sharing' }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- The help alert. -->
        <Modal :show="showSos" max-width="md" @close="showSos = false">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">
                    Send a help alert
                </h2>

                <!-- The truth, again, in the place where the person is
                     actually deciding to press the button. -->
                <p class="mt-2 rounded-lg border border-danger-100 bg-danger-50 px-4 py-3 text-sm leading-relaxed text-danger-700">
                    <span class="font-semibold">This does not call
                    anybody.</span>
                    It tells the people you name below that you need help,
                    and it sends them your emergency contacts. No emergency
                    service is contacted. If you are in danger, call the
                    emergency number yourself.
                </p>

                <!-- Who to tell. -->
                <div class="mt-5">
                    <label class="block text-sm font-medium text-ink">
                        Who should be told?
                    </label>

                    <p class="mt-1 text-xs text-ink-muted">
                        Only the people on this trip.
                    </p>

                    <ul class="mt-3 max-h-56 space-y-1 overflow-y-auto rounded-lg border border-line p-2">
                        <li
                            v-for="person in people"
                            :key="person.id"
                        >
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg p-2 transition-colors hover:bg-surface-sunken">
                                <input
                                    type="checkbox"
                                    :value="person.id"
                                    :checked="sosRecipients.includes(person.id)"
                                    class="rounded border-line text-brand-600 focus:ring-brand-500"
                                    @change="toggleSosRecipient(person.id)"
                                >

                                <UserAvatar
                                    :url="person.avatar_url"
                                    :initials="person.initials"
                                    :name="person.name"
                                    size="sm"
                                />

                                <span class="text-sm text-ink">
                                    {{ person.name }}
                                </span>
                            </label>
                        </li>
                    </ul>
                </div>

                <!-- What is wrong. -->
                <div class="mt-5">
                    <label
                        for="sos_note"
                        class="block text-sm font-medium text-ink"
                    >
                        What is happening? (optional)
                    </label>

                    <textarea
                        id="sos_note"
                        v-model="sosNote"
                        rows="3"
                        maxlength="500"
                        placeholder="I am on the trail past the tea stall and my ankle is not working."
                        class="input mt-1.5"
                    />
                </div>

                <p
                    v-if="sosError"
                    class="mt-4 text-sm text-danger-600"
                >
                    {{ sosError }}
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="showSos = false"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="btn-danger"
                        :disabled="sosBusy"
                        @click="sendSos"
                    >
                        {{ sosBusy ? 'Sending…' : 'Tell them I need help' }}
                    </button>
                </div>
            </div>
        </Modal>
    </div>
</template>
