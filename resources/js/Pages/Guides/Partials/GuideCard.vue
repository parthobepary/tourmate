<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    guide: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Link
        :href="route('guides.show', guide.slug)"
        class="block rounded-card border border-line bg-surface-card p-5 shadow-card transition-colors hover:border-brand-200"
    >
        <div class="flex items-start gap-4">
            <img
                v-if="guide.photo_url"
                :src="guide.photo_url"
                :alt="guide.name"
                class="size-14 shrink-0 rounded-full object-cover"
                loading="lazy"
            >

            <div
                v-else
                class="flex size-14 shrink-0 items-center justify-center rounded-full bg-surface-sunken text-lg font-semibold text-ink-muted"
                aria-hidden="true"
            >
                {{ guide.name?.charAt(0)?.toUpperCase() }}
            </div>

            <div class="min-w-0 flex-1">
                <h3 class="truncate text-base font-semibold text-ink">
                    {{ guide.name }}
                </h3>

                <p
                    v-if="guide.rating_count > 0"
                    class="mt-0.5 text-xs text-ink-muted"
                >
                    <span class="font-medium text-ink">{{ guide.rating }}</span>
                    out of 5 · {{ guide.rating_count }}
                    {{ guide.rating_count === 1 ? 'review' : 'reviews' }}
                </p>

                <p v-else class="mt-0.5 text-xs text-ink-muted">
                    No reviews yet
                </p>

                <p
                    v-if="guide.years_experience"
                    class="mt-0.5 text-xs text-ink-muted"
                >
                    {{ guide.years_experience }} years of experience
                </p>
            </div>
        </div>

        <div
            v-if="guide.languages?.length || guide.specialities?.length"
            class="mt-4 flex flex-wrap gap-1.5"
        >
            <span
                v-for="language in guide.languages"
                :key="language"
                class="pill bg-surface-sunken text-ink-muted ring-line"
            >
                {{ language }}
            </span>

            <span
                v-for="speciality in guide.specialities"
                :key="speciality"
                class="pill bg-brand-50 text-brand-700 ring-brand-100"
            >
                {{ speciality }}
            </span>
        </div>

        <p
            v-if="guide.destinations?.length"
            class="mt-3 text-xs text-ink-muted"
        >
            {{ guide.destinations.join(' · ') }}
        </p>

        <!-- The rate is shown only when a moderator has checked it.
             Otherwise nothing is shown at all — an unchecked number
             would be a price nobody has looked at. -->
        <p class="mt-3 text-sm font-medium text-ink">
            <template v-if="guide.rate">
                {{ guide.rate.rate_min }} – {{ guide.rate.rate_max }}
            </template>

            <template v-else>
                <span class="font-normal text-ink-muted">
                    Rate not checked yet
                </span>
            </template>
        </p>
    </Link>
</template>
