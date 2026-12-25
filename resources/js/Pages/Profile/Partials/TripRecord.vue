<script setup>
/**
 * How many trips this person has actually seen through.
 *
 * This is the thing somebody reads before agreeing to travel with a
 * stranger, so it says plainly what it counts rather than showing a
 * bare number that could mean anything.
 *
 * The rate is out of the trips they were on that were **closed off**,
 * not every trip they ever joined. A trip nobody finished counts for
 * neither side — otherwise one planner forgetting the paperwork would
 * quietly lower the standing of everybody who travelled with them.
 */
const props = defineProps({
    record: { type: Object, required: true },
    name: { type: String, default: '' },
});

/**
 * A new traveller has not failed at anything, so there is no rate to
 * show them — and showing "0%" would say that they had.
 */
const hasRecord = () => props.record.rate !== null;
</script>

<template>
    <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
        <div class="flex items-start justify-between gap-3">
            <h2 class="section-title">Trip record</h2>

            <span
                v-if="record.is_trusted"
                class="inline-flex shrink-0 items-center gap-1 rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 ring-1 ring-success-100"
            >
                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>

                Trusted traveller
            </span>
        </div>

        <template v-if="hasRecord()">
            <div class="mt-4 flex items-baseline gap-3">
                <p class="text-3xl font-bold tracking-tight text-ink">
                    {{ record.rate }}%
                </p>

                <p class="text-sm text-ink-muted">
                    {{ record.completed }} of {{ record.finished }}
                    {{ record.finished === 1 ? 'trip' : 'trips' }} completed
                </p>
            </div>

            <!-- The bar is the same number again, for somebody skimming. -->
            <div
                class="mt-3 h-1.5 overflow-hidden rounded-full bg-surface-sunken"
                role="presentation"
            >
                <div
                    class="h-full rounded-full"
                    :class="record.is_trusted ? 'bg-success-600' : 'bg-brand-500'"
                    :style="{ width: `${record.rate}%` }"
                />
            </div>

            <p class="hint mt-3">
                Counted from the trips that were closed off by their
                planner, who confirms who actually travelled. Upcoming
                trips are not in it.
            </p>
        </template>

        <template v-else>
            <p class="mt-3 rounded-lg bg-surface-sunken px-3 py-4 text-sm text-ink-muted">
                No finished trips yet. This fills in once a trip
                {{ name || 'this traveller' }} went on has been closed off
                by its planner.
            </p>
        </template>

        <p
            v-if="hasRecord() && ! record.is_trusted"
            class="hint mt-2"
        >
            The trusted badge needs {{ record.trusted_from }} completed
            trips at {{ record.trusted_rate }}% or better.
        </p>
    </div>
</template>
