<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The moderation queue.
 *
 * **A moderator is the only person who can approve a listing or say
 * that a price has been checked.** That separation is the whole point
 * of the page: the provider cannot approve their own listing and
 * cannot mark their own price as verified, because then the check
 * would be worth nothing.
 */
const props = defineProps({
    listings: { type: Object, required: true },
    status: { type: String, default: 'pending' },
});

const page = usePage();
const busy = ref(null);
const verifyForm = ref({});
const showVerify = ref(null);

const statusOptions = [
    { value: 'pending', label: 'Waiting for a decision' },
    { value: 'approved', label: 'Listed' },
    { value: 'all', label: 'Everything' },
];

function showStatus(status) {
    router.get(
        route('moderation.accommodations.index'),
        { status },
        { preserveScroll: true, preserveState: true },
    );
}

function act(listing, action, extra = {}) {
    if (busy.value) {
        return;
    }

    busy.value = listing.id;

    router.post(
        route(`moderation.accommodations.${action}`, listing.id),
        extra,
        {
            preserveScroll: true,
            onFinish: () => { busy.value = null; },
        },
    );
}

function openVerify(listing) {
    verifyForm.value = {
        price_min: listing.price_min ?? '',
        price_max: listing.price_max ?? '',
        currency: listing.currency ?? 'BDT',
    };

    showVerify.value = listing.id;
}

function submitVerify(listing) {
    act(listing, 'verify-price', {
        price_min: verifyForm.value.price_min,
        price_max: verifyForm.value.price_max,
        currency: verifyForm.value.currency,
    });

    showVerify.value = null;
}
</script>

<template>
    <Head title="Accommodation moderation" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Accommodation moderation"
                description="Approve a listing, or take it off the site. Only you can say that a price has been checked — that is what makes the price worth trusting."
                width="max-w-5xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-5 page-gutter">
                <ModerationNav />

                <!-- The piles. -->
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="option in statusOptions"
                        :key="option.value"
                        type="button"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium transition-colors"
                        :class="status === option.value
                            ? 'bg-brand-600 text-white'
                            : 'bg-surface-card text-ink-muted ring-line hover:bg-surface-sunken hover:text-ink'"
                        :aria-pressed="status === option.value"
                        @click="showStatus(option.value)"
                    >
                        {{ option.label }}
                    </button>
                </div>

                <EmptyState
                    v-if="! listings.data.length"
                    title="Nothing in this pile"
                    description="There are no listings waiting for a decision."
                />

                <article
                    v-for="listing in listings.data"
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
                                <template v-if="listing.destination">
                                    · {{ listing.destination }}
                                </template>
                            </p>

                            <p
                                v-if="listing.description"
                                class="mt-2 line-clamp-3 text-xs leading-relaxed text-ink-muted"
                            >
                                {{ listing.description }}
                            </p>
                        </div>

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
                                Not listed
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

                    <!-- The price as it stands. The moderator checks this
                         against the property's own site. -->
                    <div class="mt-3 rounded-lg bg-surface-sunken px-3 py-2">
                        <p class="text-xs font-medium text-ink-muted">
                            The price on the listing
                        </p>

                        <p class="mt-0.5 text-sm text-ink">
                            <template v-if="listing.price_min !== null || listing.price_max !== null">
                                {{ listing.price_min ?? '—' }} – {{ listing.price_max ?? '—' }}
                                <span class="text-xs text-ink-faint">{{ listing.currency }}</span>
                            </template>
                            <template v-else>
                                <span class="text-ink-muted">No price has been typed.</span>
                            </template>
                        </p>

                        <p
                            v-if="listing.price_verified && listing.price_verified_at"
                            class="mt-1 text-xs text-ink-faint"
                        >
                            Checked on {{ listing.price_verified_at }}
                        </p>

                        <p v-else class="mt-1 text-xs text-ink-faint">
                            Nothing is shown to travellers until you check it.
                        </p>
                    </div>

                    <!-- The actions. -->
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button
                            v-if="! listing.is_approved"
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-3 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                            :disabled="busy === listing.id"
                            @click="act(listing, 'approve')"
                        >
                            Approve
                        </button>

                        <button
                            v-else
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken disabled:opacity-60"
                            :disabled="busy === listing.id"
                            @click="act(listing, 'unapprove')"
                        >
                            Take off the site
                        </button>

                        <button
                            v-if="! listing.price_verified"
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken disabled:opacity-60"
                            :disabled="busy === listing.id"
                            @click="openVerify(listing)"
                        >
                            Check the price
                        </button>

                        <button
                            v-else
                            type="button"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken disabled:opacity-60"
                            :disabled="busy === listing.id"
                            @click="act(listing, 'unverify-price')"
                        >
                            Stop showing the price
                        </button>

                        <a
                            :href="route('accommodations.show', listing.slug)"
                            class="inline-flex min-h-[2.5rem] items-center rounded-lg border border-line bg-surface-card px-3 text-sm font-medium text-ink hover:bg-surface-sunken"
                        >
                            Open the page
                        </a>
                    </div>

                    <!-- The price check. -->
                    <form
                        v-if="showVerify === listing.id"
                        class="mt-3 space-y-3 rounded-lg border border-line p-3"
                        @submit.prevent="submitVerify(listing)"
                    >
                        <p class="text-xs font-medium text-ink-muted">
                            Check the rate against the property's own site, then record it.
                            A price you record here is the one travellers see.
                        </p>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label :for="`min-${listing.id}`" class="block text-xs font-medium text-ink-muted">Lowest rate</label>
                                <input
                                    :id="`min-${listing.id}`"
                                    v-model="verifyForm.price_min"
                                    type="number"
                                    min="0"
                                    required
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div>
                                <label :for="`max-${listing.id}`" class="block text-xs font-medium text-ink-muted">Highest rate</label>
                                <input
                                    :id="`max-${listing.id}`"
                                    v-model="verifyForm.price_max"
                                    type="number"
                                    min="0"
                                    required
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                            </div>

                            <div>
                                <label :for="`currency-${listing.id}`" class="block text-xs font-medium text-ink-muted">Currency</label>
                                <select
                                    :id="`currency-${listing.id}`"
                                    v-model="verifyForm.currency"
                                    class="mt-1 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                                >
                                    <option value="BDT">BDT</option>
                                    <option value="USD">USD</option>
                                    <option value="INR">INR</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button
                                type="submit"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg bg-brand-600 px-3 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                                :disabled="busy === listing.id"
                            >
                                Record the price
                            </button>

                            <button
                                type="button"
                                class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium text-ink-muted hover:bg-surface-sunken hover:text-ink"
                                @click="showVerify = null"
                            >
                                Cancel
                            </button>
                        </div>
                    </form>
                </article>

                <!-- The pagination. -->
                <nav
                    v-if="listings.meta?.links?.length"
                    class="flex flex-wrap gap-1"
                    aria-label="Pagination"
                >
                    <component
                        :is="link.url ? 'a' : 'span'"
                        v-for="(link, index) in listings.meta.links"
                        :key="index"
                        :href="link.url ?? undefined"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm"
                        :class="link.active
                            ? 'bg-brand-600 text-white'
                            : (link.url
                                ? 'bg-surface-card text-ink-muted ring-line hover:bg-surface-sunken'
                                : 'bg-surface-card text-ink-faint')"
                        v-html="link.label"
                    />
                </nav>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
