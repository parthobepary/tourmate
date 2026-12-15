<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * The provider's own side of their property.
 *
 * **The one rule this page has to make obvious:** a price the
 * provider types is not a price a traveller sees. Only a moderator
 * can mark a price as checked, so the form says so next to the field
 * and the listing shows its state plainly.
 */
const props = defineProps({
    provider: { type: Object, required: true },
    listings: { type: Array, default: () => [] },
    types: { type: Object, default: () => ({}) },
    amenities: { type: Object, default: () => ({}) },
});

const editing = ref(null);
const showProviderForm = ref(false);
const showNewListing = ref(false);

// The provider's own details.
const providerForm = useForm({
    name: props.provider.name,
    website: props.provider.website ?? '',
    phone: props.provider.phone ?? '',
    address: '',
    locality: '',
    destination: '',
    latitude: '',
    longitude: '',
});

// A blank listing.
const newForm = useForm({
    name: '',
    type: 'hotel',
    description: '',
    address: '',
    locality: '',
    destination: '',
    latitude: '',
    longitude: '',
    capacity: '',
    amenities: [],
    price_min: '',
    price_max: '',
    currency: 'BDT',
    booking_url: '',
});

const editingForm = useForm({
    name: '',
    type: 'hotel',
    description: '',
    address: '',
    locality: '',
    destination: '',
    latitude: '',
    longitude: '',
    capacity: '',
    amenities: [],
    price_min: '',
    price_max: '',
    currency: 'BDT',
    booking_url: '',
});

const amenityKeys = computed(() => Object.keys(props.amenities));

function openEditor(listing) {
    editing.value = listing.id;

    editingForm.name = listing.name;
    editingForm.type = listing.type;
    editingForm.description = listing.description ?? '';
    editingForm.address = listing.address ?? '';
    editingForm.locality = listing.locality ?? '';
    editingForm.destination = listing.destination ?? '';
    editingForm.latitude = listing.latitude ?? '';
    editingForm.longitude = listing.longitude ?? '';
    editingForm.capacity = listing.capacity ?? '';
    editingForm.amenities = [...(listing.amenity_keys ?? listing.amenities ?? [])];
    editingForm.price_min = listing.price_min ?? '';
    editingForm.price_max = listing.price_max ?? '';
    editingForm.currency = listing.currency ?? 'BDT';
    editingForm.booking_url = listing.booking_url ?? '';
}

function closeEditor() {
    editing.value = null;
}

function toggleAmenity(form, amenity) {
    const index = form.amenities.indexOf(amenity);

    if (index === -1) {
        form.amenities.push(amenity);
    } else {
        form.amenities.splice(index, 1);
    }
}

function saveProvider() {
    providerForm.patch(route('accommodations.provider.update', props.provider.id), {
        preserveScroll: true,
        onSuccess: () => { showProviderForm.value = false; },
    });
}

function createListing() {
    newForm.post(route('accommodations.provider.listings.store', props.provider.id), {
        preserveScroll: true,
        onSuccess: () => {
            showNewListing.value = false;
            newForm.reset();
            newForm.amenities = [];
        },
    });
}

function saveListing(listing) {
    editingForm.patch(route('accommodations.provider.listings.update', listing.id), {
        preserveScroll: true,
        onSuccess: () => { editing.value = null; },
    });
}
</script>

<template>
    <Head :title="provider.name" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="provider.name"
                description="Your property and its listings. A moderator checks every listing and every price before a traveller sees it."
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-6 page-gutter">
                <!-- The property's own details. -->
                <section class="rounded-card border border-line bg-surface-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-ink">The property</h2>

                            <p class="mt-1 text-xs text-ink-muted">
                                <template v-if="provider.is_verified">
                                    {{ provider.freshness }}.
                                </template>
                                <template v-else>
                                    We have not checked these details yet.
                                </template>
                            </p>
                        </div>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                            @click="showProviderForm = ! showProviderForm"
                        >
                            {{ showProviderForm ? 'Close' : 'Edit details' }}
                        </button>
                    </div>

                    <div
                        v-if="showProviderForm"
                        class="mt-4 space-y-3 border-t border-line pt-4"
                    >
                        <div>
                            <label for="provider-name" class="block text-xs font-medium text-ink-muted">Name</label>
                            <input
                                id="provider-name"
                                v-model="providerForm.name"
                                type="text"
                                class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                            >
                            <p
                                v-if="providerForm.errors.name"
                                class="mt-1 text-xs text-danger-600"
                            >
                                {{ providerForm.errors.name }}
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="provider-website" class="block text-xs font-medium text-ink-muted">Website</label>
                                <input
                                    id="provider-website"
                                    v-model="providerForm.website"
                                    type="url"
                                    placeholder="https://"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div>
                                <label for="provider-phone" class="block text-xs font-medium text-ink-muted">Phone</label>
                                <input
                                    id="provider-phone"
                                    v-model="providerForm.phone"
                                    type="text"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="provider-locality" class="block text-xs font-medium text-ink-muted">Town or area</label>
                                <input
                                    id="provider-locality"
                                    v-model="providerForm.locality"
                                    type="text"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div>
                                <label for="provider-destination" class="block text-xs font-medium text-ink-muted">Destination</label>
                                <input
                                    id="provider-destination"
                                    v-model="providerForm.destination"
                                    type="text"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="provider-latitude" class="block text-xs font-medium text-ink-muted">Latitude</label>
                                <input
                                    id="provider-latitude"
                                    v-model="providerForm.latitude"
                                    type="number"
                                    step="any"
                                    min="-90"
                                    max="90"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div>
                                <label for="provider-longitude" class="block text-xs font-medium text-ink-muted">Longitude</label>
                                <input
                                    id="provider-longitude"
                                    v-model="providerForm.longitude"
                                    type="number"
                                    step="any"
                                    min="-180"
                                    max="180"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>
                        </div>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                            :disabled="providerForm.processing"
                            @click="saveProvider"
                        >
                            {{ providerForm.processing ? 'Saving…' : 'Save details' }}
                        </button>
                    </div>
                </section>

                <!-- The listings. -->
                <section class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-sm font-semibold text-ink">
                            Listings
                        </h2>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-3 text-sm font-semibold text-white hover:bg-brand-700"
                            @click="showNewListing = ! showNewListing"
                        >
                            Add a listing
                        </button>
                    </div>

                    <!-- The new listing form. -->
                    <form
                        v-if="showNewListing"
                        class="rounded-card border border-line bg-surface-card p-5"
                        @submit.prevent="createListing"
                    >
                        <h3 class="text-sm font-semibold text-ink">A new listing</h3>

                        <p class="mt-1 text-xs text-ink-muted">
                            A new listing starts unapproved and its price starts unchecked. A
                            moderator checks both before anybody sees them.
                        </p>

                        <div class="mt-4 space-y-3">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="new-name" class="block text-xs font-medium text-ink-muted">Name</label>
                                    <input
                                        id="new-name"
                                        v-model="newForm.name"
                                        type="text"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                    <p v-if="newForm.errors.name" class="mt-1 text-xs text-danger-600">
                                        {{ newForm.errors.name }}
                                    </p>
                                </div>

                                <div>
                                    <label for="new-type" class="block text-xs font-medium text-ink-muted">Kind of place</label>
                                    <select
                                        id="new-type"
                                        v-model="newForm.type"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                        <option
                                            v-for="(label, value) in types"
                                            :key="value"
                                            :value="value"
                                        >
                                            {{ label }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="new-locality" class="block text-xs font-medium text-ink-muted">Town or area</label>
                                    <input
                                        id="new-locality"
                                        v-model="newForm.locality"
                                        type="text"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label for="new-destination" class="block text-xs font-medium text-ink-muted">Destination</label>
                                    <input
                                        id="new-destination"
                                        v-model="newForm.destination"
                                        type="text"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="new-capacity" class="block text-xs font-medium text-ink-muted">Sleeps</label>
                                <input
                                    id="new-capacity"
                                    v-model="newForm.capacity"
                                    type="number"
                                    min="1"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div>
                                <label for="new-description" class="block text-xs font-medium text-ink-muted">Description</label>
                                <textarea
                                    id="new-description"
                                    v-model="newForm.description"
                                    rows="3"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                />
                            </div>

                            <!-- The price. The note under it is the point. -->
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="new-price-min" class="block text-xs font-medium text-ink-muted">Lowest rate (BDT)</label>
                                    <input
                                        id="new-price-min"
                                        v-model="newForm.price_min"
                                        type="number"
                                        min="0"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label for="new-price-max" class="block text-xs font-medium text-ink-muted">Highest rate (BDT)</label>
                                    <input
                                        id="new-price-max"
                                        v-model="newForm.price_max"
                                        type="number"
                                        min="0"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label for="new-booking-url" class="block text-xs font-medium text-ink-muted">Booking page</label>
                                    <input
                                        id="new-booking-url"
                                        v-model="newForm.booking_url"
                                        type="url"
                                        placeholder="https://"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>
                            </div>

                            <p class="rounded-lg bg-surface-sunken px-3 py-2 text-xs text-ink-muted">
                                A rate you type here is **not** shown to travellers. A moderator has
                                to check it first, and changing it puts it back in the queue.
                            </p>

                            <!-- The amenities. -->
                            <div>
                                <p class="text-xs font-medium text-ink-muted">What it has</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button
                                        v-for="amenity in amenityKeys"
                                        :key="amenity"
                                        type="button"
                                        class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium transition-colors"
                                        :class="newForm.amenities.includes(amenity)
                                            ? 'bg-brand-600 text-white'
                                            : 'bg-surface-sunken text-ink-muted hover:text-ink'"
                                        :aria-pressed="newForm.amenities.includes(amenity)"
                                        @click="toggleAmenity(newForm, amenity)"
                                    >
                                        {{ amenities[amenity] }}
                                    </button>
                                </div>
                            </div>

                            <button
                                type="submit"
                                class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                                :disabled="newForm.processing"
                            >
                                {{ newForm.processing ? 'Adding…' : 'Add listing' }}
                            </button>
                        </div>
                    </form>

                    <!-- The listings themselves. -->
                    <article
                        v-for="listing in listings"
                        :key="listing.id"
                        class="rounded-card border border-line bg-surface-card p-4"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-ink">
                                    {{ listing.name }}
                                </h3>

                                <p class="mt-0.5 text-xs text-ink-muted">
                                    {{ listing.type_label }}
                                    <template v-if="listing.locality">
                                        · {{ listing.locality }}
                                    </template>
                                </p>
                            </div>

                            <!-- The state. The two badges say exactly
                                 where the listing has got to. -->
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-if="listing.is_approved"
                                    class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-medium text-success-700"
                                >
                                    Listed
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center rounded-full bg-warning-50 px-2 py-0.5 text-[11px] font-medium text-warning-700"
                                >
                                    Waiting to be checked
                                </span>

                                <span
                                    v-if="listing.price_verified"
                                    class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-medium text-success-700"
                                >
                                    Price checked
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center rounded-full bg-surface-sunken px-2 py-0.5 text-[11px] font-medium text-ink-muted"
                                >
                                    Price not checked
                                </span>
                            </div>
                        </div>

                        <p class="mt-2 text-xs text-ink-muted">
                            <template v-if="listing.price">
                                Showing {{ listing.price.price_min }} – {{ listing.price.price_max }} to travellers.
                            </template>
                            <template v-else>
                                No price is shown to travellers.
                            </template>
                        </p>

                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                                @click="openEditor(listing)"
                            >
                                {{ editing === listing.id ? 'Close' : 'Edit listing' }}
                            </button>

                            <a
                                :href="route('accommodations.show', listing.slug)"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                            >
                                See the page
                            </a>
                        </div>

                        <!-- The editor. -->
                        <form
                            v-if="editing === listing.id"
                            class="mt-4 space-y-3 border-t border-line pt-4"
                            @submit.prevent="saveListing(listing)"
                        >
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label :for="`name-${listing.id}`" class="block text-xs font-medium text-ink-muted">Name</label>
                                    <input
                                        :id="`name-${listing.id}`"
                                        v-model="editingForm.name"
                                        type="text"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label :for="`type-${listing.id}`" class="block text-xs font-medium text-ink-muted">Kind of place</label>
                                    <select
                                        :id="`type-${listing.id}`"
                                        v-model="editingForm.type"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                        <option
                                            v-for="(label, value) in types"
                                            :key="value"
                                            :value="value"
                                        >
                                            {{ label }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label :for="`locality-${listing.id}`" class="block text-xs font-medium text-ink-muted">Town or area</label>
                                    <input
                                        :id="`locality-${listing.id}`"
                                        v-model="editingForm.locality"
                                        type="text"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label :for="`destination-${listing.id}`" class="block text-xs font-medium text-ink-muted">Destination</label>
                                    <input
                                        :id="`destination-${listing.id}`"
                                        v-model="editingForm.destination"
                                        type="text"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label :for="`capacity-${listing.id}`" class="block text-xs font-medium text-ink-muted">Sleeps</label>
                                    <input
                                        :id="`capacity-${listing.id}`"
                                        v-model="editingForm.capacity"
                                        type="number"
                                        min="1"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label :for="`lat-${listing.id}`" class="block text-xs font-medium text-ink-muted">Latitude</label>
                                    <input
                                        :id="`lat-${listing.id}`"
                                        v-model="editingForm.latitude"
                                        type="number"
                                        step="any"
                                        min="-90"
                                        max="90"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label :for="`lng-${listing.id}`" class="block text-xs font-medium text-ink-muted">Longitude</label>
                                    <input
                                        :id="`lng-${listing.id}`"
                                        v-model="editingForm.longitude"
                                        type="number"
                                        step="any"
                                        min="-180"
                                        max="180"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>
                            </div>

                            <div>
                                <label :for="`description-${listing.id}`" class="block text-xs font-medium text-ink-muted">Description</label>
                                <textarea
                                    :id="`description-${listing.id}`"
                                    v-model="editingForm.description"
                                    rows="3"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                />
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label :for="`price-min-${listing.id}`" class="block text-xs font-medium text-ink-muted">Lowest rate (BDT)</label>
                                    <input
                                        :id="`price-min-${listing.id}`"
                                        v-model="editingForm.price_min"
                                        type="number"
                                        min="0"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label :for="`price-max-${listing.id}`" class="block text-xs font-medium text-ink-muted">Highest rate (BDT)</label>
                                    <input
                                        :id="`price-max-${listing.id}`"
                                        v-model="editingForm.price_max"
                                        type="number"
                                        min="0"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>

                                <div>
                                    <label :for="`booking-${listing.id}`" class="block text-xs font-medium text-ink-muted">Booking page</label>
                                    <input
                                        :id="`booking-${listing.id}`"
                                        v-model="editingForm.booking_url"
                                        type="url"
                                        placeholder="https://"
                                        class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                    >
                                </div>
                            </div>

                            <p
                                v-if="editingForm.errors.price_min || editingForm.errors.price_max"
                                class="text-xs text-danger-600"
                            >
                                {{ editingForm.errors.price_min || editingForm.errors.price_max }}
                            </p>

                            <p class="rounded-lg bg-surface-sunken px-3 py-2 text-xs text-ink-muted">
                                Changing the rate puts it back in the queue. A moderator has to
                                check it again before travellers see it.
                            </p>

                            <div>
                                <p class="text-xs font-medium text-ink-muted">What it has</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button
                                        v-for="amenity in amenityKeys"
                                        :key="amenity"
                                        type="button"
                                        class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium transition-colors"
                                        :class="editingForm.amenities.includes(amenity)
                                            ? 'bg-brand-600 text-white'
                                            : 'bg-surface-sunken text-ink-muted hover:text-ink'"
                                        :aria-pressed="editingForm.amenities.includes(amenity)"
                                        @click="toggleAmenity(editingForm, amenity)"
                                    >
                                        {{ amenities[amenity] }}
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[2.75rem] items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                                    :disabled="editingForm.processing"
                                >
                                    {{ editingForm.processing ? 'Saving…' : 'Save listing' }}
                                </button>

                                <button
                                    type="button"
                                    class="inline-flex min-h-[2.75rem] items-center rounded-lg px-4 text-sm font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink"
                                    @click="closeEditor"
                                >
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </article>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
