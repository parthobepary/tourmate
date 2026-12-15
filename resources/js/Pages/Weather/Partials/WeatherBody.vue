<script setup>
import EmptyState from '@/Components/EmptyState.vue';

/**
 * The body of the weather page, shared by the two layouts.
 */
defineProps({
    form: { type: Object, required: true },
    forecasts: { type: Array, default: () => [] },
    limitations: { type: Object, default: () => ({}) },
    loading: { type: Boolean, default: false },
    // The icon for a condition. It is passed in rather than computed
    // here, so the same mark is used everywhere.
    iconFor: { type: Function, required: true },
});

defineEmits(['search']);
</script>

<template>
    <div class="space-y-6">
        <!-- The search. -->
        <form
            class="rounded-lg border border-line bg-surface-card p-4"
            @submit.prevent="$emit('search')"
        >
            <div class="grid gap-3 sm:grid-cols-[1fr_11rem_auto]">
                <div>
                    <label for="destination" class="block text-sm font-medium text-ink">
                        Where are you going?
                    </label>
                    <input
                        id="destination"
                        v-model="form.destination"
                        type="text"
                        placeholder="Pokhara, Dhaka, Ella…"
                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                    >
                </div>

                <div>
                    <label for="date" class="block text-sm font-medium text-ink">
                        From
                    </label>
                    <input
                        id="date"
                        v-model="form.date"
                        type="date"
                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                    >
                </div>

                <div class="flex items-end">
                    <button
                        type="submit"
                        class="inline-flex min-h-[2.75rem] w-full items-center justify-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60 sm:w-auto"
                        :disabled="loading"
                    >
                        {{ loading ? 'Checking…' : 'Check' }}
                    </button>
                </div>
            </div>
        </form>

        <!-- The forecast is still being looked up. -->
        <div v-if="forecasts === null || loading" class="space-y-3" role="status">
            <p class="text-sm text-ink-muted">
                Looking up the forecast. The first time for a place can take up to a minute.
            </p>
            <div v-for="n in 3" :key="n" class="h-28 animate-pulse rounded-lg bg-surface-card" />
        </div>

        <!-- The forecast. -->
        <div v-else-if="forecasts.length" class="space-y-3">
            <article
                v-for="forecast in forecasts"
                :key="forecast.date"
                class="rounded-lg border border-line bg-surface-card p-4"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="text-2xl leading-none" aria-hidden="true">
                            {{ iconFor(forecast.condition) }}
                        </span>

                        <div>
                            <h2 class="text-sm font-semibold text-ink">
                                {{ forecast.day_label }}
                                <span class="font-normal text-ink-muted">· {{ forecast.date }}</span>
                            </h2>

                            <p v-if="forecast.condition" class="mt-0.5 text-sm text-ink">
                                {{ forecast.condition }}
                            </p>

                            <p v-if="forecast.summary" class="mt-1 max-w-prose text-sm text-ink-muted">
                                {{ forecast.summary }}
                            </p>
                        </div>
                    </div>

                    <div class="text-right">
                        <p v-if="forecast.high_c !== null" class="text-lg font-semibold text-ink">
                            {{ Math.round(forecast.high_c) }}°
                        </p>
                        <p v-if="forecast.low_c !== null" class="text-xs text-ink-muted">
                            Low {{ Math.round(forecast.low_c) }}°
                        </p>
                        <p v-if="forecast.rain_chance !== null" class="mt-1 text-xs text-ink-muted">
                            {{ Math.round(forecast.rain_chance) }}% chance of rain
                        </p>
                    </div>
                </div>

                <!-- The provenance. Who said it, and when. A forecast
                     that has gone stale says so rather than pretending
                     it is current. -->
                <p class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-line pt-3 text-xs text-ink-faint">
                    <span>{{ forecast.freshness }}</span>
                    <span v-if="forecast.provider">From {{ forecast.provider }}</span>
                    <a
                        v-if="forecast.source_url"
                        :href="forecast.source_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 text-ink-muted hover:underline"
                    >
                        Source
                    </a>
                    <span
                        v-if="! forecast.is_fresh"
                        class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-600"
                    >
                        This one is old — check again before you travel
                    </span>
                </p>
            </article>
        </div>

        <!-- Nothing at all. The page says why, rather than showing an
             empty space. -->
        <EmptyState
            v-else-if="form.destination"
            title="No forecast for that yet"
            description="We could not find a forecast for those dates. The source may not cover that place — we would rather say nothing than show you a guess."
        />

        <EmptyState
            v-else
            title="Check the weather"
            description="Tell us where you are going and when, and we will look the forecast up."
        />

        <!-- The limits, stated plainly. -->
        <div
            v-if="limitations.notes?.length"
            class="rounded-lg border border-line bg-surface-sunken p-4"
        >
            <h2 class="text-xs font-semibold text-ink">What this forecast can and cannot tell you</h2>
            <ul class="mt-2 space-y-1.5 text-xs text-ink-muted">
                <li v-for="(note, index) in limitations.notes" :key="index">
                    {{ note }}
                </li>
            </ul>
        </div>
    </div>
</template>
