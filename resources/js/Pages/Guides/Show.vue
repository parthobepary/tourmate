<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import EmptyState from '@/Components/EmptyState.vue';
import RequestGuideForm from '@/Pages/Guides/Partials/RequestGuideForm.vue';
import ReportGuideForm from '@/Pages/Guides/Partials/ReportGuideForm.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    guide: {
        type: Object,
        required: true,
    },
    reviews: {
        type: Array,
        default: () => [],
    },
    // The contact details, or null. The server only sends them to
    // somebody entitled to see them.
    contact: {
        type: Object,
        default: null,
    },
    canRequest: {
        type: Boolean,
        default: false,
    },
    canReport: {
        type: Boolean,
        default: false,
    },
    services: {
        type: Array,
        default: () => [],
    },
    reportReasons: {
        type: Object,
        default: () => ({}),
    },
    reportKinds: {
        type: Object,
        default: () => ({}),
    },
    tours: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

// Whether the guide has an account the traveller can message. A guide
// added by a moderator has no account, so there is nobody to message.
const hasOwner = computed(() => Boolean(props.guide.owner_id));
</script>

<template>
    <Head :title="guide.name" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template #header>
            <PageHeader
                :title="guide.name"
                :description="guide.bio || 'A local guide looking for travellers.'"
                width="max-w-5xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-6 page-gutter">
                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="space-y-6 lg:col-span-2">
                        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
                            <div class="flex items-start gap-4">
                                <img
                                    v-if="guide.photo_url"
                                    :src="guide.photo_url"
                                    :alt="guide.name"
                                    class="size-16 shrink-0 rounded-full object-cover"
                                >

                                <div
                                    v-else
                                    class="flex size-16 shrink-0 items-center justify-center rounded-full bg-surface-sunken text-xl font-semibold text-ink-muted"
                                    aria-hidden="true"
                                >
                                    {{ guide.name?.charAt(0)?.toUpperCase() }}
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p
                                        v-if="guide.rating_count > 0"
                                        class="text-sm text-ink-muted"
                                    >
                                        <span class="font-medium text-ink">
                                            {{ guide.rating }}
                                        </span>
                                        out of 5 · {{ guide.rating_count }}
                                        {{ guide.rating_count === 1 ? 'review' : 'reviews' }}
                                    </p>

                                    <p
                                        v-else
                                        class="text-sm text-ink-muted"
                                    >
                                        No reviews yet
                                    </p>

                                    <p
                                        v-if="guide.years_experience"
                                        class="mt-0.5 text-sm text-ink-muted"
                                    >
                                        {{ guide.years_experience }} years of experience
                                    </p>
                                </div>
                            </div>

                            <div
                                v-if="guide.languages?.length || guide.specialities?.length || guide.destinations?.length"
                                class="mt-5 space-y-3 border-t border-line pt-4"
                            >
                                <div v-if="guide.languages?.length">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                        Speaks
                                    </p>

                                    <p class="mt-1 text-sm text-ink">
                                        {{ guide.languages.join(', ') }}
                                    </p>
                                </div>

                                <div v-if="guide.specialities?.length">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                        Known for
                                    </p>

                                    <p class="mt-1 text-sm text-ink">
                                        {{ guide.specialities.join(', ') }}
                                    </p>
                                </div>

                                <div v-if="guide.destinations?.length">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                        Works in
                                    </p>

                                    <p class="mt-1 text-sm text-ink">
                                        {{ guide.destinations.join(', ') }}
                                    </p>
                                </div>
                            </div>

                            <!-- The rate. A rate is shown only when a
                                 moderator has checked it. -->
                            <div class="mt-5 border-t border-line pt-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                    Rate
                                </p>

                                <p class="mt-1 text-lg font-semibold text-ink">
                                    <template v-if="guide.rate">
                                        {{ guide.rate.rate_min }} – {{ guide.rate.rate_max }}
                                    </template>

                                    <template v-else>
                                        <span class="text-sm font-normal text-ink-muted">
                                            The guide's rate has not been checked yet, so it is
                                            not shown here. Ask them directly.
                                        </span>
                                    </template>
                                </p>

                                <p
                                    v-if="guide.rate && guide.rate_verified_at"
                                    class="hint"
                                >
                                    Checked on {{ guide.rate_verified_at }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="services.length > 0"
                            class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                        >
                            <h2 class="section-title">What they offer</h2>

                            <ul class="mt-4 space-y-4">
                                <li
                                    v-for="service in services"
                                    :key="service.id"
                                    class="border-b border-line pb-4 last:border-0 last:pb-0"
                                >
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <h3 class="text-sm font-semibold text-ink">
                                            {{ service.title }}
                                        </h3>

                                        <p class="text-sm font-medium text-ink">
                                            <template v-if="service.price">
                                                {{ service.price.price_min }} – {{ service.price.price_max }}
                                            </template>

                                            <template v-else>
                                                <span class="text-xs font-normal text-ink-muted">
                                                    Price not checked yet
                                                </span>
                                            </template>
                                        </p>
                                    </div>

                                    <p
                                        v-if="service.description"
                                        class="mt-1 text-sm text-ink-muted"
                                    >
                                        {{ service.description }}
                                    </p>

                                    <p class="mt-1 text-xs text-ink-faint">
                                        <template v-if="service.duration_label">
                                            {{ service.duration_label }}
                                        </template>

                                        <template v-if="service.duration_label && service.group_size">
                                            ·
                                        </template>

                                        <template v-if="service.group_size">
                                            Up to {{ service.group_size }} people
                                        </template>
                                    </p>
                                </li>
                            </ul>
                        </div>

                        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
                            <h2 class="section-title">Reviews</h2>

                            <div v-if="reviews.length === 0" class="mt-4">
                                <EmptyState
                                    title="No reviews yet"
                                    description="A review can only be written by a traveller whose request was completed."
                                />
                            </div>

                            <ul v-else class="mt-4 space-y-4">
                                <li
                                    v-for="review in reviews"
                                    :key="review.id"
                                    class="border-b border-line pb-4 last:border-0 last:pb-0"
                                >
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-sm font-medium text-ink">
                                            {{ review.author?.name ?? 'A traveller' }}
                                        </p>

                                        <p class="text-sm font-medium text-ink">
                                            {{ review.rating }} / 5
                                        </p>
                                    </div>

                                    <p
                                        v-if="review.body"
                                        class="mt-1 text-sm text-ink-muted"
                                    >
                                        {{ review.body }}
                                    </p>

                                    <p class="mt-1 text-xs text-ink-faint">
                                        <template v-if="review.service">
                                            {{ review.service }}
                                        </template>

                                        <template v-if="review.service && review.travel_date">
                                            ·
                                        </template>

                                        <template v-if="review.travel_date">
                                            {{ review.travel_date }}
                                        </template>
                                    </p>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <!-- The contact details. The server only sends
                             them when this reader is entitled to
                             them. -->
                        <div
                            v-if="contact"
                            class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                        >
                            <h2 class="section-title">Contact</h2>

                            <p class="mt-1 text-xs text-ink-muted">
                                The guide accepted your request, so their
                                details are here.
                            </p>

                            <ul class="mt-4 space-y-2 text-sm text-ink">
                                <li v-if="contact.phone">
                                    <span class="text-ink-muted">Phone:</span>
                                    {{ contact.phone }}
                                </li>

                                <li v-if="contact.email">
                                    <span class="text-ink-muted">Email:</span>
                                    {{ contact.email }}
                                </li>

                                <li v-if="contact.whatsapp">
                                    <span class="text-ink-muted">WhatsApp:</span>
                                    {{ contact.whatsapp }}
                                </li>
                            </ul>
                        </div>

                        <RequestGuideForm
                            v-if="canRequest"
                            :guide="guide"
                            :services="services"
                            :tours="tours"
                        />

                        <div
                            v-else-if="! isLoggedIn"
                            class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                        >
                            <h2 class="section-title">Ask this guide</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                Sign in to send a request. A request is not
                                a booking — nothing is charged and nothing
                                is reserved.
                            </p>

                            <Link
                                :href="route('login')"
                                class="btn-primary mt-4"
                            >
                                Sign in
                            </Link>
                        </div>

                        <ReportGuideForm
                            v-if="canReport"
                            :guide="guide"
                            :reasons="reportReasons"
                            :kinds="reportKinds"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-6 page-gutter">
                <PageHeader
                    :title="guide.name"
                    :description="guide.bio || 'A local guide looking for travellers.'"
                />

                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="space-y-6 lg:col-span-2">
                        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
                            <div class="flex items-start gap-4">
                                <img
                                    v-if="guide.photo_url"
                                    :src="guide.photo_url"
                                    :alt="guide.name"
                                    class="size-16 shrink-0 rounded-full object-cover"
                                >

                                <div
                                    v-else
                                    class="flex size-16 shrink-0 items-center justify-center rounded-full bg-surface-sunken text-xl font-semibold text-ink-muted"
                                    aria-hidden="true"
                                >
                                    {{ guide.name?.charAt(0)?.toUpperCase() }}
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p
                                        v-if="guide.rating_count > 0"
                                        class="text-sm text-ink-muted"
                                    >
                                        <span class="font-medium text-ink">
                                            {{ guide.rating }}
                                        </span>
                                        out of 5 · {{ guide.rating_count }}
                                        {{ guide.rating_count === 1 ? 'review' : 'reviews' }}
                                    </p>

                                    <p
                                        v-else
                                        class="text-sm text-ink-muted"
                                    >
                                        No reviews yet
                                    </p>

                                    <p
                                        v-if="guide.years_experience"
                                        class="mt-0.5 text-sm text-ink-muted"
                                    >
                                        {{ guide.years_experience }} years of experience
                                    </p>
                                </div>
                            </div>

                            <div
                                v-if="guide.languages?.length || guide.specialities?.length || guide.destinations?.length"
                                class="mt-5 space-y-3 border-t border-line pt-4"
                            >
                                <div v-if="guide.languages?.length">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                        Speaks
                                    </p>

                                    <p class="mt-1 text-sm text-ink">
                                        {{ guide.languages.join(', ') }}
                                    </p>
                                </div>

                                <div v-if="guide.specialities?.length">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                        Known for
                                    </p>

                                    <p class="mt-1 text-sm text-ink">
                                        {{ guide.specialities.join(', ') }}
                                    </p>
                                </div>

                                <div v-if="guide.destinations?.length">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                        Works in
                                    </p>

                                    <p class="mt-1 text-sm text-ink">
                                        {{ guide.destinations.join(', ') }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5 border-t border-line pt-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                    Rate
                                </p>

                                <p class="mt-1 text-lg font-semibold text-ink">
                                    <template v-if="guide.rate">
                                        {{ guide.rate.rate_min }} – {{ guide.rate.rate_max }}
                                    </template>

                                    <template v-else>
                                        <span class="text-sm font-normal text-ink-muted">
                                            The guide's rate has not been checked yet, so it is
                                            not shown here. Ask them directly.
                                        </span>
                                    </template>
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="services.length > 0"
                            class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                        >
                            <h2 class="section-title">What they offer</h2>

                            <ul class="mt-4 space-y-4">
                                <li
                                    v-for="service in services"
                                    :key="service.id"
                                    class="border-b border-line pb-4 last:border-0 last:pb-0"
                                >
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <h3 class="text-sm font-semibold text-ink">
                                            {{ service.title }}
                                        </h3>

                                        <p class="text-sm font-medium text-ink">
                                            <template v-if="service.price">
                                                {{ service.price.price_min }} – {{ service.price.price_max }}
                                            </template>

                                            <template v-else>
                                                <span class="text-xs font-normal text-ink-muted">
                                                    Price not checked yet
                                                </span>
                                            </template>
                                        </p>
                                    </div>

                                    <p
                                        v-if="service.description"
                                        class="mt-1 text-sm text-ink-muted"
                                    >
                                        {{ service.description }}
                                    </p>

                                    <p class="mt-1 text-xs text-ink-faint">
                                        <template v-if="service.duration_label">
                                            {{ service.duration_label }}
                                        </template>

                                        <template v-if="service.duration_label && service.group_size">
                                            ·
                                        </template>

                                        <template v-if="service.group_size">
                                            Up to {{ service.group_size }} people
                                        </template>
                                    </p>
                                </li>
                            </ul>
                        </div>

                        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
                            <h2 class="section-title">Reviews</h2>

                            <div v-if="reviews.length === 0" class="mt-4">
                                <EmptyState
                                    title="No reviews yet"
                                    description="A review can only be written by a traveller whose request was completed."
                                />
                            </div>

                            <ul v-else class="mt-4 space-y-4">
                                <li
                                    v-for="review in reviews"
                                    :key="review.id"
                                    class="border-b border-line pb-4 last:border-0 last:pb-0"
                                >
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-sm font-medium text-ink">
                                            {{ review.author?.name ?? 'A traveller' }}
                                        </p>

                                        <p class="text-sm font-medium text-ink">
                                            {{ review.rating }} / 5
                                        </p>
                                    </div>

                                    <p
                                        v-if="review.body"
                                        class="mt-1 text-sm text-ink-muted"
                                    >
                                        {{ review.body }}
                                    </p>

                                    <p class="mt-1 text-xs text-ink-faint">
                                        <template v-if="review.service">
                                            {{ review.service }}
                                        </template>

                                        <template v-if="review.service && review.travel_date">
                                            ·
                                        </template>

                                        <template v-if="review.travel_date">
                                            {{ review.travel_date }}
                                        </template>
                                    </p>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
                            <h2 class="section-title">Ask this guide</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                Sign in to send a request. A request is not a
                                booking — nothing is charged and nothing is
                                reserved.
                            </p>

                            <Link :href="route('login')" class="btn-primary mt-4">
                                Sign in
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
