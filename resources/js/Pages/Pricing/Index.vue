<script setup>
import PublicNav from '@/Components/PublicNav.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // Every plan, as the config describes it.
    plans: {
        type: Array,
        required: true,
    },
    currency: {
        type: String,
        default: 'BDT',
    },
    trial_days: {
        type: Number,
        default: 0,
    },
    grace_days: {
        type: Number,
        default: 0,
    },
    provider: {
        type: String,
        default: 'manual',
    },
    provider_is_available: {
        type: Boolean,
        default: true,
    },
    // The signed-in person's plan and limits. Null for a guest.
    entitlements: {
        type: Object,
        default: null,
    },
});

const form = useForm({ plan: '' });

// The plan the person is on, or the free plan for a guest.
const currentPlan = computed(() => props.entitlements?.plan ?? 'free');

// The plan the person is looking at. The free plan is highlighted when
// they are on it, so the page always says where they stand.
const isCurrent = (plan) => plan.key === currentPlan.value;

function choose(plan) {
    // The free plan needs no subscription — everybody is on it.
    if (plan.is_free) {
        return;
    }

    form.plan = plan.key;
    form.post('/billing/subscribe');
}

// The limits, written the way a person would say them. The numbers
// come from the same config the server enforces them from, so the page
// cannot promise more than the check allows.
function limitText(limit, value) {
    if (value === true) {
        return 'Included';
    }

    if (value === false) {
        return 'Not included';
    }

    if (value === null || value === undefined) {
        return 'Unlimited';
    }

    const labels = {
        trips: 'trips',
        travellers_per_trip: 'travellers per trip',
        photos_per_trip: 'photos per trip',
        documents_per_trip: 'documents per trip',
        guide_profiles: 'guide profiles',
        accommodation_listings: 'property listings',
        ai_features: 'AI features',
        expense_export: 'expense export',
        offline_access: 'offline access',
    };

    return `${value} ${labels[limit] ?? limit.replace(/_/g, ' ')}`;
}

// The limits that are worth showing — the ones a person would ask
// about. The internal switches are not.
const shownLimits = [
    'trips',
    'travellers_per_trip',
    'photos_per_trip',
    'documents_per_trip',
    'ai_features',
];

const limitLabels = {
    trips: 'Trips you can post',
    travellers_per_trip: 'Travellers per trip',
    photos_per_trip: 'Photos per trip',
    documents_per_trip: 'Documents per trip',
    ai_features: 'AI itinerary drafts and bus ranking',
};
</script>

<template>
    <Head title="Plans" />

    <div class="min-h-screen bg-surface-page">
        <PublicNav wide />

        <div class="page-gutter page-body">
            <div class="mx-auto max-w-5xl">
                <div class="mx-auto max-w-2xl text-center">
                    <h1 class="page-title">Plans</h1>

                    <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                        TourMate is free to use. Premium removes the limits on
                        the things a traveller who plans often runs out of —
                        trips, travellers, photos and the AI drafting your
                        itinerary.
                    </p>

                    <p
                        v-if="provider === 'manual'"
                        class="mt-3 text-sm leading-relaxed text-ink-muted"
                    >
                        Right now Premium starts as a
                        <strong class="font-semibold text-ink">
                            {{ trial_days }}-day trial
                        </strong>
                        — no card, nothing charged. When we take payments
                        properly you will be told before anything is charged.
                    </p>
                </div>

                <!-- The plans. -->
                <div class="mt-8 grid gap-4 md:grid-cols-2">
                    <article
                        v-for="plan in plans"
                        :key="plan.key"
                        class="card flex flex-col p-5"
                        :class="isCurrent(plan) ? 'ring-2 ring-brand-500' : ''"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="section-title">
                                    {{ plan.name }}
                                </h2>

                                <p class="mt-1 text-sm text-ink-muted">
                                    {{ plan.blurb }}
                                </p>
                            </div>

                            <span
                                v-if="isCurrent(plan)"
                                class="pill bg-brand-50 text-brand-700 ring-brand-200"
                            >
                                Your plan
                            </span>
                        </div>

                        <p class="mt-4 flex items-baseline gap-1.5">
                            <span class="text-3xl font-bold tracking-tight text-ink">
                                {{ plan.is_free ? 'Free' : plan.price_label }}
                            </span>

                            <span
                                v-if="! plan.is_free"
                                class="text-sm text-ink-muted"
                            >
                                per {{ plan.interval_label }}
                            </span>
                        </p>

                        <!-- What the plan allows. -->
                        <dl class="mt-5 space-y-2 border-t border-line pt-4">
                            <div
                                v-for="limit in shownLimits"
                                :key="limit"
                                class="flex items-baseline justify-between gap-3"
                            >
                                <dt class="text-sm text-ink-muted">
                                    {{ limitLabels[limit] }}
                                </dt>

                                <dd class="shrink-0 text-sm font-medium text-ink">
                                    {{ limitText(limit, plan.limits[limit]) }}
                                </dd>
                            </div>
                        </dl>

                        <!-- What it does. -->
                        <ul class="mt-4 space-y-1.5">
                            <li
                                v-for="feature in plan.features"
                                :key="feature"
                                class="flex items-start gap-2 text-sm text-ink-muted"
                            >
                                <svg
                                    class="mt-0.5 size-4 shrink-0 text-success-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="2"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M4.5 12.75l6 6 9-13.5"
                                    />
                                </svg>

                                <span>{{ feature }}</span>
                            </li>
                        </ul>

                        <div class="mt-auto pt-5">
                            <button
                                v-if="! isCurrent(plan)"
                                type="button"
                                class="w-full"
                                :class="plan.is_free ? 'btn-secondary' : 'btn-primary'"
                                :disabled="form.processing"
                                @click="choose(plan)"
                            >
                                <template v-if="plan.is_free">
                                    The free plan
                                </template>
                                <template v-else-if="provider === 'manual'">
                                    Start the {{ trial_days }}-day trial
                                </template>
                                <template v-else>
                                    Choose {{ plan.name }}
                                </template>
                            </button>

                            <p
                                v-else
                                class="text-center text-sm font-medium text-brand-700"
                            >
                                You are on this plan
                            </p>
                        </div>
                    </article>
                </div>

                <!-- The terms, plainly. -->
                <div class="mt-8 card p-5">
                    <h2 class="section-title">What happens when you cancel</h2>

                    <ul class="mt-3 space-y-2 text-sm leading-relaxed text-ink-muted">
                        <li class="flex items-start gap-2">
                            <span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ink-faint" />
                            <span>
                                You keep Premium until the period you have paid
                                for ends. Nothing is taken away the moment you
                                ask to stop.
                            </span>
                        </li>

                        <li
                            v-if="grace_days > 0"
                            class="flex items-start gap-2"
                        >
                            <span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ink-faint" />
                            <span>
                                If a payment fails, you have
                                {{ grace_days }} days to fix it. Your plan stays
                                on the whole time.
                            </span>
                        </li>

                        <li class="flex items-start gap-2">
                            <span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ink-faint" />
                            <span>
                                Every payment and every change is written down
                                on your
                                <Link
                                    :href="route('billing.subscription')"
                                    class="link-brand"
                                >
                                    subscription page
                                </Link>,
                                so you can always see what you were charged and
                                when.
                            </span>
                        </li>
                    </ul>
                </div>

                <p class="mt-6 text-center text-xs text-ink-faint">
                    A traveller who has not paid gets the free plan. The limits
                    above are the limits the server enforces — the page is not
                    what stops you going over them.
                </p>
            </div>
        </div>
    </div>
</template>
