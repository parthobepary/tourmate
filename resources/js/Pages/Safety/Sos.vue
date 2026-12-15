<script setup>
import PublicNav from '@/Components/PublicNav.vue';
import EmergencyNumbersPanel from '@/Components/EmergencyNumbersPanel.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    tour: {
        type: Object,
        required: true,
    },
    // The alerts that have been raised on this trip.
    alerts: {
        type: Array,
        default: () => [],
    },
    // The people on the trip who may be told.
    people: {
        type: Array,
        default: () => [],
    },
    // The emergency numbers for the trip's destination.
    resources: {
        type: Object,
        default: () => ({}),
    },
});

const note = ref('');
const recipients = ref([]);
const busy = ref(false);
const error = ref('');

function toggle(id) {
    recipients.value = recipients.value.includes(id)
        ? recipients.value.filter((value) => value !== id)
        : [...recipients.value, id];
}

function send() {
    if (busy.value) {
        return;
    }

    if (recipients.value.length === 0) {
        error.value = 'Choose at least one person on the trip to tell.';

        return;
    }

    error.value = '';
    busy.value = true;

    router.post(
        route('tours.sos.store', props.tour.slug),
        {
            note: note.value || null,
            recipients: recipients.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                busy.value = false;
                note.value = '';
                recipients.value = [];
            },
            onError: (errors) => {
                busy.value = false;
                error.value = errors.recipients ?? 'The alert could not be sent.';
            },
        },
    );
}

/**
 * The alerts that are still running.
 */
const openAlerts = computed(() => props.alerts.filter((alert) => ! alert.is_resolved));
</script>

<template>
    <Head :title="`Help — ${tour.title}`" />

    <div class="min-h-screen bg-surface-page">
        <PublicNav />

        <main class="py-8">
            <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                        Need help on this trip?
                    </h1>

                    <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                        Tell the people you name that you need help, and send
                        them your emergency contacts so they can call
                        somebody rather than only read a notification.
                    </p>
                </div>

                <!-- The truth, in the place where the person is actually
                     deciding to press the button. -->
                <div class="rounded-card border border-danger-100 bg-danger-50 p-4 shadow-card sm:p-6">
                    <h2 class="text-base font-semibold text-danger-700">
                        This does not call anybody
                    </h2>

                    <p class="mt-2 text-sm leading-relaxed text-danger-700">
                        No emergency service is contacted, no message is sent
                        to a phone number, and no rescue is dispatched. What
                        happens is that the people you name below are told
                        that you need help, and they are given your emergency
                        contacts.
                    </p>

                    <p class="mt-3 text-sm leading-relaxed text-danger-700">
                        <span class="font-semibold">
                            If you are in danger, dial the emergency number
                            yourself.
                        </span>
                        It is at the bottom of this page.
                    </p>
                </div>

                <!-- The alert. -->
                <div class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6">
                    <h2 class="section-title">
                        Send a help alert
                    </h2>

                    <!-- Who to tell. -->
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-ink">
                            Who should be told?
                        </label>

                        <p class="mt-1 text-xs text-ink-muted">
                            Only the people on this trip. You pick who is
                            told — being on the trip is not enough.
                        </p>

                        <ul class="mt-3 max-h-64 space-y-1 overflow-y-auto rounded-lg border border-line p-2">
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
                                        @change="toggle(person.id)"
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
                            v-model="note"
                            rows="3"
                            maxlength="500"
                            placeholder="I am on the trail past the tea stall and my ankle is not working."
                            class="input mt-1.5"
                        />
                    </div>

                    <p
                        v-if="error"
                        class="mt-4 text-sm text-danger-600"
                    >
                        {{ error }}
                    </p>

                    <button
                        type="button"
                        class="btn-danger mt-5"
                        :disabled="busy"
                        @click="send"
                    >
                        {{ busy ? 'Sending…' : 'Tell them I need help' }}
                    </button>
                </div>

                <!-- The alerts that have been raised. -->
                <div
                    v-if="alerts.length"
                    class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6"
                >
                    <h2 class="section-title">
                        The alerts on this trip
                    </h2>

                    <ul class="mt-4 divide-y divide-line rounded-lg border border-line">
                        <li
                            v-for="alert in alerts"
                            :key="alert.id"
                            class="px-4 py-3"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <UserAvatar
                                        :url="alert.person?.avatar_url"
                                        :initials="alert.person?.initials"
                                        :name="alert.person?.name"
                                        size="sm"
                                    />

                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink">
                                            {{ alert.person?.name }}
                                        </p>

                                        <p class="text-xs text-ink-muted">
                                            {{ alert.is_resolved ? 'Stood down' : 'Still open' }}
                                            <template v-if="alert.note">
                                                · {{ alert.note }}
                                            </template>
                                        </p>
                                    </div>
                                </div>

                                <span
                                    v-if="! alert.is_resolved"
                                    class="shrink-0 rounded-full bg-danger-50 px-2.5 py-1 text-xs font-medium text-danger-700"
                                >
                                    Open
                                </span>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- The numbers. -->
                <div class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6">
                    <EmergencyNumbersPanel :resources="resources" compact />
                </div>
            </div>
        </main>
    </div>
</template>
