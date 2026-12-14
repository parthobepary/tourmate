<script setup>
import { computed } from 'vue';

/**
 * One property in a list.
 *
 * The card is careful about three things:
 *
 * - **A price is shown only when it has been checked.** When the price
 *   is null the card says so plainly rather than showing a dash that
 *   reads like a missing value.
 * - **A sponsored listing is labelled.** It is never dressed up as an
 *   organic result.
 * - **Nothing here is a booking.** The card has no dates and no
 *   availability, because the app does not know them.
 */
const props = defineProps({
    listing: { type: Object, required: true },
});

const stars = computed(() => {
    const rating = props.listing.rating ?? 0;

    return Math.round(rating);
});
</script>

<template>
    <article class="overflow-hidden rounded-card border border-line bg-surface-card">
        <div class="flex flex-col sm:flex-row">
            <!-- The photo. A listing with no photo gets a plain band
                 rather than a broken image. -->
            <div class="shrink-0 sm:w-48">
                <img
                    v-if="listing.photo"
                    :src="listing.photo"
                    :alt="listing.name"
                    class="h-36 w-full object-cover sm:h-full"
                    loading="lazy"
                >
                <div
                    v-else
                    class="flex h-36 w-full items-center justify-center bg-surface-sunken text-xs text-ink-faint sm:h-full"
                >
                    No photo
                </div>
            </div>

            <div class="min-w-0 flex-1 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-ink">
                            <a
                                :href="route('accommodations.show', listing.slug)"
                                class="hover:underline"
                            >
                                {{ listing.name }}
                            </a>
                        </h3>

                        <p class="mt-0.5 text-xs text-ink-muted">
                            <span>{{ listing.type_label }}</span>
                            <template v-if="listing.locality">
                                <span aria-hidden="true"> · </span>
                                <span>{{ listing.locality }}</span>
                            </template>
                            <template v-if="listing.destination">
                                <span aria-hidden="true"> · </span>
                                <span>{{ listing.destination }}</span>
                            </template>
                        </p>
                    </div>

                    <!-- The sponsored label. -->
                    <span
                        v-if="listing.is_sponsored"
                        class="inline-flex shrink-0 items-center rounded-full bg-warning-50 px-2 py-0.5 text-[11px] font-semibold text-warning-700"
                    >
                        Sponsored
                    </span>
                </div>

                <!-- The price. The whole point of the phase: an unchecked
                     price shows nothing at all. -->
                <p class="mt-3 text-sm">
                    <span
                        v-if="listing.price"
                        class="font-semibold text-ink"
                    >
                        {{ listing.price.price_min }} – {{ listing.price.price_max }}
                    </span>
                    <span
                        v-else
                        class="text-xs text-ink-faint"
                    >
                        Price not checked yet — ask the property for rates
                    </span>
                </p>

                <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                    <span v-if="listing.capacity">
                        Sleeps {{ listing.capacity }}
                    </span>

                    <span v-if="listing.rating_count > 0" class="inline-flex items-center gap-1">
                        <span class="text-ink-faint" aria-hidden="true">★</span>
                        <span>{{ listing.rating.toFixed(1) }}</span>
                        <span class="text-ink-faint">({{ listing.rating_count }})</span>
                    </span>

                    <span
                        v-if="listing.provider"
                        class="inline-flex items-center gap-1"
                    >
                        {{ listing.provider.name }}
                        <span
                            v-if="listing.provider.is_verified"
                            class="rounded-full bg-success-50 px-1.5 py-0.5 text-[10px] font-medium text-success-700"
                        >
                            {{ listing.provider.freshness }}
                        </span>
                    </span>
                </p>

                <!-- The amenities. -->
                <ul
                    v-if="listing.amenities?.length"
                    class="mt-2 flex flex-wrap gap-1.5"
                >
                    <li
                        v-for="amenity in listing.amenities"
                        :key="amenity"
                        class="rounded-full bg-surface-sunken px-2 py-0.5 text-[11px] text-ink-muted"
                    >
                        {{ amenity }}
                    </li>
                </ul>
            </div>
        </div>
    </article>
</template>
