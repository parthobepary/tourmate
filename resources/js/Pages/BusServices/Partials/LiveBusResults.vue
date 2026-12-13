<script setup>
import { classLabels, formatDuration } from '@/Composables/busStatus';
import { computed } from 'vue';

/**
 * What the live web check turned up.
 *
 * Every row is unverified — it was read off a page, not checked against
 * our own catalogue — so it is labelled as such and kept visually apart
 * from the catalogue results.
 */
const props = defineProps({
    live: { type: Object, default: null },
    loading: { type: Boolean, default: false },
});

const services = computed(() => props.live?.services ?? []);

const duration = computed(() => formatDuration(props.live?.duration_minutes));
</script>

<template>
    <div class="mt-4 border-t border-line pt-4">
        <p
            v-if="loading"
            class="text-sm text-ink-muted"
        >
            Searching…
        </p>

        <template v-else>
            <p
                v-if="services.length === 0"
                class="text-sm text-ink-muted"
            >
                Nothing came back for that route. Try another city, or check
                with the operator directly.
            </p>

            <p
                v-else
                class="mb-3 rounded-lg bg-brand-50 px-3 py-2 text-xs font-medium text-brand-800"
            >
                Unverified — these were read off the operators' pages, not
                checked against our catalogue. Confirm with the operator
                before you travel.
            </p>

            <ul
                v-if="services.length > 0"
                class="space-y-2"
            >
                <li
                    v-for="(service, index) in services"
                    :key="index"
                    class="rounded-lg border border-dashed border-line-strong bg-surface-sunken p-3"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">
                                {{ service.provider }}
                            </p>

                            <p class="mt-0.5 text-sm text-ink-muted">
                                <span class="font-medium text-ink">{{ service.from }}</span>
                                →
                                <span class="font-medium text-ink">{{ service.to }}</span>
                            </p>
                        </div>

                        <span
                            v-if="service.class"
                            class="pill shrink-0"
                        >
                            {{ classLabels[service.class] ?? service.class }}
                        </span>
                    </div>

                    <dl class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-muted">
                        <div
                            v-if="service.departure_time"
                            class="flex gap-1"
                        >
                            <dt>Departs</dt>
                            <dd class="font-medium text-ink">{{ service.departure_time }}</dd>
                        </div>

                        <div
                            v-if="service.fare_min"
                            class="flex gap-1"
                        >
                            <dt>Fare</dt>
                            <dd class="font-medium text-ink">{{ service.fare_min }}–{{ service.fare_max }}</dd>
                        </div>
                    </dl>

                    <a
                        v-if="service.source_url"
                        :href="service.source_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-2 inline-flex min-h-[2rem] items-center text-xs font-medium text-brand-700 hover:text-brand-800"
                    >
                        Where this was found
                    </a>
                </li>
            </ul>

            <p
                v-if="live?.explanation"
                class="mt-3 text-sm leading-relaxed text-ink-muted"
            >
                {{ live.explanation }}
            </p>
        </template>
    </div>
</template>
