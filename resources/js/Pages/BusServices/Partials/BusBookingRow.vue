<script setup>
import { bookingStatusClasses, bookingStatusLabels, classLabels } from '@/Composables/busStatus';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * One bus booking in the traveller's panel.
 *
 * There is no e-ticket. The row records the intent to travel, links to
 * the operator's own booking site, and keeps the traveller's own
 * confirmation code once they have booked.
 */
const props = defineProps({
    booking: { type: Object, required: true },
});

const statusLabels = bookingStatusLabels;
const statusClasses = bookingStatusClasses;

// The traveller's own confirmation code, and any note they want to keep
// with the booking.
const reference = ref(props.booking.reference ?? '');
const notes = ref(props.booking.notes ?? '');

const saving = ref(false);

function persist() {
    if (saving.value) {
        return;
    }

    saving.value = true;

    router.patch(
        route('bus-bookings.update', props.booking.id),
        { reference: reference.value, notes: notes.value },
        { preserveScroll: true, preserveState: true, onFinish: () => { saving.value = false; } },
    );
}

function setStatus(status) {
    router.patch(
        route('bus-bookings.update', props.booking.id),
        { status },
        { preserveScroll: true, preserveState: true },
    );
}

function remove() {
    router.delete(
        route('bus-bookings.destroy', props.booking.id),
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <li class="rounded-card border border-line bg-surface-card p-4 shadow-card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="font-semibold text-ink">
                    {{ booking.provider }}
                </p>

                <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-muted">
                    <span class="font-medium text-ink">{{ booking.from }}</span>

                    <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>

                    <span class="font-medium text-ink">{{ booking.to }}</span>
                </p>

                <p class="mt-1 text-xs text-ink-muted">
                    {{ booking.travel_date }}
                    <span v-if="booking.departure_time"> · {{ booking.departure_time }}</span>
                    <span v-if="booking.class"> · {{ classLabels[booking.class] ?? booking.class }}</span>
                    <span v-if="booking.seats > 1"> · {{ booking.seats }} seats</span>
                </p>
            </div>

            <span
                class="pill shrink-0 ring-1"
                :class="statusClasses[booking.status] ?? statusClasses.planned"
            >
                {{ statusLabels[booking.status] ?? booking.status }}
            </span>
        </div>

        <!-- The traveller's own confirmation code, once they have booked. -->
        <div class="mt-4 grid gap-3 border-t border-line pt-3 sm:grid-cols-2">
            <label class="block">
                <span class="text-xs uppercase tracking-wide text-ink-faint">
                    Confirmation code
                </span>

                <input
                    v-model="reference"
                    type="text"
                    maxlength="120"
                    placeholder="Paste the code the operator gave you"
                    class="input mt-1 w-full"
                >
            </label>

            <label class="block">
                <span class="text-xs uppercase tracking-wide text-ink-faint">
                    Notes
                </span>

                <input
                    v-model="notes"
                    type="text"
                    maxlength="1000"
                    placeholder="Pickup point, seat number, anything"
                    class="input mt-1 w-full"
                >
            </label>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button
                type="button"
                class="btn-secondary px-3 py-2"
                :disabled="saving"
                @click="persist"
            >
                {{ saving ? 'Saving…' : 'Save details' }}
            </button>

            <a
                v-if="booking.status !== 'cancelled' && booking.url"
                :href="booking.url"
                target="_blank"
                rel="noopener noreferrer"
                class="btn-secondary px-3 py-2"
            >
                Book with {{ booking.provider }}
            </a>

            <!-- No website to book on, so the counter takes the booking
                 and the link is the phone number. -->
            <a
                v-else-if="booking.status !== 'cancelled' && booking.phone"
                :href="`tel:${booking.phone.replace(/[^+\d]/g, '')}`"
                class="btn-secondary px-3 py-2"
            >
                Call {{ booking.provider }}
            </a>

            <button
                v-if="booking.status !== 'booked'"
                type="button"
                class="btn-secondary px-3 py-2"
                @click="setStatus('booked')"
            >
                Mark booked
            </button>

            <button
                v-else
                type="button"
                class="btn-secondary px-3 py-2"
                @click="setStatus('planned')"
            >
                Mark planned
            </button>

            <button
                v-if="booking.status !== 'cancelled'"
                type="button"
                class="btn-secondary px-3 py-2"
                @click="setStatus('cancelled')"
            >
                Cancel
            </button>

            <button
                type="button"
                class="btn-secondary px-3 py-2 text-danger-700"
                @click="remove"
            >
                Remove
            </button>
        </div>
    </li>
</template>
