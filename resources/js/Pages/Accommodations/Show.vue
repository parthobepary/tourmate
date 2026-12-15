<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import ReportListingDialog from '@/Pages/Accommodations/Partials/ReportListingDialog.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * One property, in detail.
 *
 * Three things this page will not do:
 *
 * - **It will not show a price that has not been checked.**
 * - **It will not show availability, because it does not know any.**
 * - **It will not call the link out a booking.** The link goes to the
 *   property's own page, and the wording says so.
 */
const props = defineProps({
    listing: { type: Object, required: true },
    reportReasons: { type: Array, default: () => [] },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const showReport = ref(false);
const showTripForm = ref(false);
const selectedTour = ref(null);
const adding = ref(false);

// The trips the traveller may shortlist onto. The shared layout hands
// the reader's own trips down through the page props.
const tours = computed(() => {
    const fromProps = page.props.trips;

    if (Array.isArray(fromProps)) {
        return fromProps;
    }

    return page.props.auth?.user?.trips ?? [];
});

function addToTrip() {
    if (adding.value || ! selectedTour.value) {
        return;
    }

    adding.value = true;

    router.post(
        route('tours.accommodations.store', selectedTour.value),
        { accommodation_listing_id: props.listing.id },
        {
            preserveScroll: true,
            onSuccess: () => { showTripForm.value = false; },
            onFinish: () => { adding.value = false; },
        },
    );
}
</script>

<template>
    <Head :title="listing.name" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                :title="listing.name"
                :description="`${listing.type_label}${listing.locality ? ' · ' + listing.locality : ''}`"
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-6 page-gutter">
                <!-- The sponsored label, at the top, where it cannot be
                     missed. -->
                <p
                    v-if="listing.is_sponsored"
                    class="rounded-lg bg-warning-50 px-4 py-3 text-sm text-warning-800"
                >
                    <span class="font-semibold">Sponsored.</span>
                    This is a paid placement. It is not a result we chose for you.
                </p>

                <!-- The photos. -->
                <div
                    v-if="listing.photos?.length"
                    class="grid gap-2 sm:grid-cols-2"
                >
                    <img
                        v-for="photo in listing.photos"
                        :key="photo"
                        :src="photo"
                        :alt="listing.name"
                        class="aspect-video w-full rounded-card object-cover"
                        loading="lazy"
                    >
                </div>

                <!-- The facts. -->
                <div class="rounded-card border border-line bg-surface-card p-5">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Kind of place</dt>
                            <dd class="mt-0.5 text-sm text-ink">{{ listing.type_label }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Sleeps</dt>
                            <dd class="mt-0.5 text-sm text-ink">
                                {{ listing.capacity ?? 'Not stated' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Where</dt>
                            <dd class="mt-0.5 text-sm text-ink">
                                <template v-if="listing.address">{{ listing.address }}</template>
                                <template v-else-if="listing.locality">{{ listing.locality }}</template>
                                <template v-else-if="listing.destination">{{ listing.destination }}</template>
                                <template v-else>Not stated</template>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Rating</dt>
                            <dd class="mt-0.5 text-sm text-ink">
                                <template v-if="listing.rating_count > 0">
                                    {{ listing.rating.toFixed(1) }}
                                    <span class="text-ink-faint">({{ listing.rating_count }} reviews)</span>
                                </template>
                                <template v-else>
                                    <span class="text-ink-faint">No reviews yet</span>
                                </template>
                            </dd>
                        </div>
                    </dl>

                    <!-- The price. -->
                    <div class="mt-5 border-t border-line pt-4">
                        <p class="text-xs font-medium text-ink-faint">Price per night</p>

                        <p v-if="listing.price" class="mt-1">
                            <span class="text-lg font-semibold text-ink">
                                {{ listing.price.price_min }} – {{ listing.price.price_max }}
                            </span>
                            <span
                                v-if="listing.price_verified_at"
                                class="ml-2 text-xs text-ink-faint"
                            >
                                checked on {{ listing.price_verified_at }}
                            </span>
                        </p>

                        <p v-else class="mt-1 text-sm text-ink-muted">
                            We have not checked this property's rates, so we do not show a
                            price. Ask them directly for the current rate.
                        </p>
                    </div>

                    <!-- The amenities. -->
                    <div v-if="listing.amenities?.length" class="mt-5 border-t border-line pt-4">
                        <p class="text-xs font-medium text-ink-faint">What it has</p>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            <li
                                v-for="amenity in listing.amenities"
                                :key="amenity"
                                class="rounded-full bg-surface-sunken px-2.5 py-1 text-xs text-ink-muted"
                            >
                                {{ amenity }}
                            </li>
                        </ul>
                    </div>

                    <!-- The description. -->
                    <div v-if="listing.description" class="mt-5 border-t border-line pt-4">
                        <p class="text-xs font-medium text-ink-faint">About the place</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink">
                            {{ listing.description }}
                        </p>
                    </div>
                </div>

                <!-- The provider. -->
                <div v-if="listing.provider" class="rounded-card border border-line bg-surface-card p-5">
                    <p class="text-xs font-medium text-ink-faint">The property</p>
                    <p class="mt-1 text-sm font-semibold text-ink">{{ listing.provider.name }}</p>

                    <p class="mt-1 text-xs text-ink-muted">
                        <template v-if="listing.provider.is_verified">
                            {{ listing.provider.freshness }}.
                        </template>
                        <template v-else>
                            We have not checked this property's details yet.
                        </template>
                    </p>

                    <!-- The link out. The wording matters: this is not a
                         booking here, it is a page on their own site. -->
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <a
                            v-if="listing.has_booking_link"
                            :href="listing.booking_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700"
                        >
                            Ask {{ listing.provider.name }} about rates
                        </a>

                        <a
                            v-if="listing.provider.website"
                            :href="listing.provider.website"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-line bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-sunken"
                        >
                            Visit their website
                        </a>

                        <span
                            v-if="listing.provider.phone"
                            class="text-sm text-ink-muted"
                        >
                            {{ listing.provider.phone }}
                        </span>
                    </div>

                    <p class="mt-3 rounded-lg bg-surface-sunken px-3 py-2 text-xs text-ink-muted">
                        Booking happens on the property's own site. Nothing you do here reserves
                        a room, and we cannot see which nights are free.
                    </p>
                </div>

                <!-- The actions. -->
                <div class="flex flex-wrap items-center gap-3">
                    <button
                        v-if="isLoggedIn"
                        type="button"
                        class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                        @click="showTripForm = ! showTripForm"
                    >
                        Add to a trip's shortlist
                    </button>

                    <a
                        v-else
                        :href="route('login')"
                        class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700"
                    >
                        Sign in to shortlist
                    </a>

                    <button
                        v-if="isLoggedIn"
                        type="button"
                        class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-line bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-sunken"
                        @click="showReport = true"
                    >
                        Report a problem
                    </button>
                </div>

                <!-- The shortlist form. -->
                <form
                    v-if="showTripForm"
                    class="rounded-card border border-line bg-surface-card p-4"
                    @submit.prevent="addToTrip"
                >
                    <p class="text-sm font-medium text-ink">Which trip?</p>

                    <p v-if="! tours.length" class="mt-2 text-sm text-ink-muted">
                        You have no trips yet. Start one first, then come back.
                    </p>

                    <div v-else class="mt-3 space-y-3">
                        <div>
                            <label for="tour" class="block text-xs font-medium text-ink-muted">Trip</label>
                            <select
                                id="tour"
                                v-model="selectedTour"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2.5 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                                <option :value="null" disabled>
                                    Choose a trip
                                </option>
                                <option
                                    v-for="tour in tours"
                                    :key="tour.id"
                                    :value="tour.id"
                                >
                                    {{ tour.title }}
                                </option>
                            </select>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                            :disabled="adding || ! selectedTour"
                        >
                            {{ adding ? 'Adding…' : 'Add to shortlist' }}
                        </button>

                        <p class="text-xs text-ink-muted">
                            A shortlist is not a booking. Nothing is reserved, and we cannot see
                            which nights are free.
                        </p>
                    </div>
                </form>
            </div>
        </div>

        <ReportListingDialog
            :show="showReport"
            :listing-id="listing.id"
            :reasons="reportReasons"
            @close="showReport = false"
        />
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav />

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-6 page-gutter">
                <PageHeader
                    :title="listing.name"
                    :description="`${listing.type_label}${listing.locality ? ' · ' + listing.locality : ''}`"
                />

                <p
                    v-if="listing.is_sponsored"
                    class="rounded-lg bg-warning-50 px-4 py-3 text-sm text-warning-800"
                >
                    <span class="font-semibold">Sponsored.</span>
                    This is a paid placement. It is not a result we chose for you.
                </p>

                <div
                    v-if="listing.photos?.length"
                    class="grid gap-2 sm:grid-cols-2"
                >
                    <img
                        v-for="photo in listing.photos"
                        :key="photo"
                        :src="photo"
                        :alt="listing.name"
                        class="aspect-video w-full rounded-card object-cover"
                        loading="lazy"
                    >
                </div>

                <div class="rounded-card border border-line bg-surface-card p-5">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Kind of place</dt>
                            <dd class="mt-0.5 text-sm text-ink">{{ listing.type_label }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Sleeps</dt>
                            <dd class="mt-0.5 text-sm text-ink">{{ listing.capacity ?? 'Not stated' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Where</dt>
                            <dd class="mt-0.5 text-sm text-ink">
                                <template v-if="listing.address">{{ listing.address }}</template>
                                <template v-else-if="listing.locality">{{ listing.locality }}</template>
                                <template v-else-if="listing.destination">{{ listing.destination }}</template>
                                <template v-else>Not stated</template>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-medium text-ink-faint">Rating</dt>
                            <dd class="mt-0.5 text-sm text-ink">
                                <template v-if="listing.rating_count > 0">
                                    {{ listing.rating.toFixed(1) }}
                                    <span class="text-ink-faint">({{ listing.rating_count }} reviews)</span>
                                </template>
                                <template v-else>
                                    <span class="text-ink-faint">No reviews yet</span>
                                </template>
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 border-t border-line pt-4">
                        <p class="text-xs font-medium text-ink-faint">Price per night</p>

                        <p v-if="listing.price" class="mt-1">
                            <span class="text-lg font-semibold text-ink">
                                {{ listing.price.price_min }} – {{ listing.price.price_max }}
                            </span>
                            <span
                                v-if="listing.price_verified_at"
                                class="ml-2 text-xs text-ink-faint"
                            >
                                checked on {{ listing.price_verified_at }}
                            </span>
                        </p>

                        <p v-else class="mt-1 text-sm text-ink-muted">
                            We have not checked this property's rates, so we do not show a
                            price. Ask them directly for the current rate.
                        </p>
                    </div>

                    <div v-if="listing.amenities?.length" class="mt-5 border-t border-line pt-4">
                        <p class="text-xs font-medium text-ink-faint">What it has</p>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            <li
                                v-for="amenity in listing.amenities"
                                :key="amenity"
                                class="rounded-full bg-surface-sunken px-2.5 py-1 text-xs text-ink-muted"
                            >
                                {{ amenity }}
                            </li>
                        </ul>
                    </div>

                    <div v-if="listing.description" class="mt-5 border-t border-line pt-4">
                        <p class="text-xs font-medium text-ink-faint">About the place</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink">
                            {{ listing.description }}
                        </p>
                    </div>
                </div>

                <div v-if="listing.provider" class="rounded-card border border-line bg-surface-card p-5">
                    <p class="text-xs font-medium text-ink-faint">The property</p>
                    <p class="mt-1 text-sm font-semibold text-ink">{{ listing.provider.name }}</p>

                    <p class="mt-1 text-xs text-ink-muted">
                        <template v-if="listing.provider.is_verified">
                            {{ listing.provider.freshness }}.
                        </template>
                        <template v-else>
                            We have not checked this property's details yet.
                        </template>
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <a
                            v-if="listing.has_booking_link"
                            :href="listing.booking_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700"
                        >
                            Ask {{ listing.provider.name }} about rates
                        </a>

                        <a
                            v-if="listing.provider.website"
                            :href="listing.provider.website"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[2.75rem] items-center rounded-lg border border-line bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-sunken"
                        >
                            Visit their website
                        </a>

                        <span v-if="listing.provider.phone" class="text-sm text-ink-muted">
                            {{ listing.provider.phone }}
                        </span>
                    </div>

                    <p class="mt-3 rounded-lg bg-surface-sunken px-3 py-2 text-xs text-ink-muted">
                        Booking happens on the property's own site. Nothing you do here reserves
                        a room, and we cannot see which nights are free.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
