<script setup>
import { classClasses, classLabels, formatDuration } from '@/Composables/busStatus';
import { computed } from 'vue';

/**
 * One bus service — the operator, when it leaves, how long it takes and
 * roughly what it costs, with a link to the operator's own booking site.
 */
const props = defineProps({
    service: { type: Object, required: true },
    // Whether the reader may save it to their panel.
    canSave: { type: Boolean, default: false },
});

const emit = defineEmits(['save']);

const classBadge = computed(() => classClasses[props.service.class] ?? classClasses.non_ac);

/**
 * How long the journey takes, in words.
 */
const duration = computed(() => formatDuration(props.service.duration_minutes));

/**
 * How many days ago the row was last checked against the operator's own
 * listing. Null when it was never checked.
 */
const daysSinceVerified = computed(() => {
    if (! props.service.last_verified_at) {
        return null;
    }

    return Math.floor(
        (Date.now() - new Date(props.service.last_verified_at).getTime()) / 86400000,
    );
});

/**
 * When the row was last checked. A stale row is worth saying out loud.
 */
const freshness = computed(() => {
    const days = daysSinceVerified.value;

    if (days === null) {
        return null;
    }

    if (days <= 0) {
        return 'Verified today';
    }

    if (days === 1) {
        return 'Verified yesterday';
    }

    if (days < 30) {
        return `Verified ${days} days ago`;
    }

    const months = Math.floor(days / 30);

    return months === 1
        ? 'Verified 1 month ago'
        : `Verified ${months} months ago`;
});

// A month without a check is stale, so the day the label first says
// "a month ago" is the day the row is called stale.
const isStale = computed(() => (daysSinceVerified.value ?? 0) >= 30);
</script>

<template>
    <article class="rounded-card border border-line bg-surface-card p-4 shadow-card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="font-semibold text-ink">
                    {{ service.provider }}
                </p>

                <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-muted">
                    <span class="font-medium text-ink">{{ service.from }}</span>

                    <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>

                    <span class="font-medium text-ink">{{ service.to }}</span>
                </p>
            </div>

            <span
                class="pill shrink-0 ring-1"
                :class="classBadge"
            >
                {{ classLabels[service.class] ?? service.class }}
            </span>
        </div>

        <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-line pt-3">
            <div>
                <dt class="text-xs uppercase tracking-wide text-ink-faint">
                    Departs
                </dt>
                <dd class="mt-0.5 text-sm font-medium text-ink">
                    {{ service.departure_time }}
                </dd>
            </div>

            <div>
                <dt class="text-xs uppercase tracking-wide text-ink-faint">
                    Takes
                </dt>
                <dd class="mt-0.5 text-sm font-medium text-ink">
                    {{ duration }}
                </dd>
            </div>

            <div>
                <dt class="text-xs uppercase tracking-wide text-ink-faint">
                    Fare
                </dt>
                <dd class="mt-0.5 text-sm font-medium text-ink">
                    {{ service.fare_min }}–{{ service.fare_max }}
                </dd>
            </div>
        </dl>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p
                v-if="freshness"
                class="text-xs"
                :class="isStale ? 'text-ink-faint' : 'text-ink-muted'"
            >
                {{ freshness }}
            </p>

            <span v-else />

            <div class="flex items-center gap-2">
                <button
                    v-if="canSave"
                    type="button"
                    class="btn-secondary px-3 py-2"
                    @click="emit('save', service)"
                >
                    Save to panel
                </button>

                <a
                    v-if="service.url"
                    :href="service.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-primary px-3 py-2"
                >
                    Book with {{ service.provider }}
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>

                <!-- No website to book on, so the counter takes the
                     booking and the link is the phone number. -->
                <a
                    v-else-if="service.phone"
                    :href="`tel:${service.phone.replace(/[^+\d]/g, '')}`"
                    class="btn-primary px-3 py-2"
                >
                    Call {{ service.provider }}
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5.643C3 4.843 3.843 4 4.643 4h1.856c.75 0 1.403.418 1.67 1.028l1.108 2.518a1.75 1.75 0 01-.41 1.86l-1.32 1.32a13.6 13.6 0 004.244 4.244l1.32-1.32a1.75 1.75 0 011.86-.41l2.518 1.108c.61.267 1.028.92 1.028 1.67v1.856c0 .8-.843 1.643-1.643 1.643A19.25 19.25 0 013 5.643z" />
                    </svg>
                </a>
            </div>
        </div>
    </article>
</template>
