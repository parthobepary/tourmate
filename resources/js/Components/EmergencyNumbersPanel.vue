<script setup>
/**
 * The emergency numbers and services for a destination.
 *
 * **The honesty is the point of this panel.** Every number carries the
 * date it was last checked, and a panel that has been checked too long
 * ago says so rather than passing stale numbers off as current. A
 * number that cannot be dialled is listed as "ask locally" instead of
 * being quietly omitted.
 */
defineProps({
    resources: {
        type: Object,
        required: true,
    },
    // Whether the panel is shown inside a trip, where the heading is
    // already there.
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div>
        <!-- The heading. In the compact form it is smaller, because the
             panel is sitting inside a page that already has one. -->
        <h2
            class="section-title"
            :class="compact ? 'text-base' : ''"
        >
            Emergency numbers
            <span
                v-if="resources.country_name"
                class="font-normal text-ink-muted"
            >
                — {{ resources.country_name }}
            </span>
        </h2>

        <!-- When the numbers were last checked. A traveller in a strange
             place is entitled to know when a number was last confirmed. -->
        <div
            v-if="resources.reviewed_at"
            class="mt-4 flex flex-wrap items-center gap-2 rounded-lg border border-line bg-surface-sunken px-4 py-3"
        >
            <span
                v-if="resources.needs_review"
                class="pill bg-danger-50 text-danger-700"
            >
                Needs checking
            </span>

            <p class="text-xs text-ink-muted">
                Last checked on
                <span class="font-medium text-ink-muted">
                    {{ resources.reviewed_at }}
                </span>
                <template v-if="resources.needs_review">
                    — that is a while ago. Confirm the number before you
                    rely on it.
                </template>
            </p>
        </div>

        <!-- The numbers to dial in an emergency. -->
        <div v-if="resources.emergency?.length" class="mt-4">
            <h3 class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                Dial this first
            </h3>

            <ul class="mt-2 divide-y divide-line rounded-lg border border-line">
                <li
                    v-for="entry in resources.emergency"
                    :key="entry.label"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-ink">
                            {{ entry.label }}
                        </p>

                        <p
                            v-if="entry.note"
                            class="mt-0.5 text-xs text-ink-muted"
                        >
                            {{ entry.note }}
                        </p>
                    </div>

                    <a
                        v-if="entry.has_number"
                        :href="`tel:${String(entry.number).replace(/\s+/g, '')}`"
                        class="inline-flex min-h-[2.5rem] shrink-0 items-center rounded-lg bg-brand-600 px-3.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700"
                    >
                        {{ entry.number }}
                    </a>

                    <span
                        v-else
                        class="shrink-0 text-xs text-ink-faint"
                    >
                        Ask locally
                    </span>
                </li>
            </ul>
        </div>

        <!-- The other services. -->
        <div v-if="resources.resources?.length" class="mt-5">
            <h3 class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                Other services
            </h3>

            <ul class="mt-2 divide-y divide-line rounded-lg border border-line">
                <li
                    v-for="entry in resources.resources"
                    :key="entry.label"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-ink">
                            {{ entry.label }}
                        </p>

                        <p
                            v-if="entry.note"
                            class="mt-0.5 text-xs text-ink-muted"
                        >
                            {{ entry.note }}
                        </p>
                    </div>

                    <a
                        v-if="entry.has_number"
                        :href="`tel:${String(entry.number).replace(/\s+/g, '')}`"
                        class="inline-flex min-h-[2.5rem] shrink-0 items-center rounded-lg border border-line px-3 text-sm font-medium text-ink transition-colors hover:bg-surface-sunken"
                    >
                        {{ entry.number }}
                    </a>

                    <span
                        v-else
                        class="shrink-0 text-xs text-ink-faint"
                    >
                        Ask locally
                    </span>
                </li>
            </ul>
        </div>

        <!-- Where the numbers came from. -->
        <p
            v-if="resources.source"
            class="mt-4 text-xs leading-relaxed text-ink-faint"
        >
            <span class="font-medium">Source:</span>
            {{ resources.source }}
        </p>

        <!-- The one thing this app must never let a person believe. -->
        <p class="mt-4 rounded-lg border border-line bg-surface-sunken px-4 py-3 text-xs leading-relaxed text-ink-muted">
            These numbers are checked by hand and dated above — they are
            not looked up live, and a number that is out of date is worse
            than one somebody confirmed. The help button inside a trip
            tells your group; it does not call anybody. If you are in
            danger, dial the number yourself.
        </p>
    </div>
</template>
