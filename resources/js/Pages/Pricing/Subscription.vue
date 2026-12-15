<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import EmptyState from '@/Components/EmptyState.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';

const props = defineProps({
    // The person's subscription, or null when they have none.
    subscription: {
        type: Object,
        default: null,
    },
    // The plan, the limits, and whether they are on a paid plan.
    entitlements: {
        type: Object,
        required: true,
    },
    plans: {
        type: Array,
        required: true,
    },
    // Every billing event about this person — the receipts.
    events: {
        type: Object,
        required: true,
    },
    provider: {
        type: String,
        default: 'manual',
    },
    provider_is_available: {
        type: Boolean,
        default: true,
    },
    trial_days: {
        type: Number,
        default: 0,
    },
});

const cancelForm = useForm({});
const subscribeForm = useForm({ plan: '' });

// The plan the person is on.
const plan = computed(
    () =>
        props.plans.find((entry) => entry.key === props.entitlements.plan) ??
        null,
);

// A subscription that is cancelled but whose paid period has not run
// out is still running, and the page says so — otherwise "Cancelled"
// reads as "you have nothing".
const stillRunning = computed(
    () =>
        props.subscription?.is_cancelled === true &&
        props.subscription?.is_paid === true,
);

function subscribe(planKey) {
    subscribeForm.plan = planKey;
    subscribeForm.post('/billing/subscribe');
}

function cancel() {
    cancelForm.post('/billing/cancel');
}

// The receipts, read the way a person reads a bank statement.
function eventLabel(event) {
    const labels = {
        'checkout.completed': 'Payment completed',
        'subscription.activated': 'Subscription started',
        'invoice.paid': 'Payment received',
        'invoice.payment_failed': 'Payment failed',
        'subscription.cancelled': 'Subscription cancelled',
        'subscription.expired': 'Subscription ended',
        'refund.issued': 'Payment refunded',
    };

    return labels[event.type] ?? event.type;
}

function amountLabel(event) {
    if (event.amount === null || event.amount === undefined) {
        return null;
    }

    // The amount is in minor units — paisa — like every other amount in
    // the app.
    const major = event.amount / 100;

    return `${event.currency ?? 'BDT'} ${major.toFixed(2)}`;
}

function statusLabel(event) {
    const labels = {
        applied: 'Done',
        ignored: 'Not needed',
        duplicate: 'Already recorded',
        failed: 'Could not be applied',
    };

    return labels[event.status] ?? event.status;
}
</script>

<template>
    <Head title="Your subscription" />

    <AuthenticatedLayout>
        <div class="page-gutter page-body">
            <div class="mx-auto max-w-3xl">
                <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="page-title">Your subscription</h1>

                        <p class="mt-1 text-sm text-ink-muted">
                            What you are on, and everything that has been
                            charged.
                        </p>
                    </div>

                    <Link :href="route('pricing.index')" class="btn-secondary">
                        See all plans
                    </Link>
                </div>

                <!-- The plan. -->
                <div class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="section-title">
                                {{ plan?.name ?? 'Free' }}
                            </p>

                            <p class="mt-1 text-sm text-ink-muted">
                                <template v-if="subscription">
                                    {{ subscription.status_label }}
                                </template>
                                <template v-else>
                                    You are on the free plan. You have not
                                    paid for anything.
                                </template>
                            </p>
                        </div>

                        <span
                            v-if="entitlements.is_premium"
                            class="pill bg-brand-50 text-brand-700 ring-brand-200"
                        >
                            Premium
                        </span>
                    </div>

                    <dl
                        v-if="subscription"
                        class="mt-4 space-y-2 border-t border-line pt-4 text-sm"
                    >
                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-muted">Started</dt>
                            <dd class="font-medium text-ink">
                                {{ subscription.starts_at }}
                            </dd>
                        </div>

                        <div class="flex justify-between gap-3">
                            <dt class="text-ink-muted">
                                {{ stillRunning ? 'Ends' : 'Ended' }}
                            </dt>
                            <dd class="font-medium text-ink">
                                {{ subscription.ends_at ?? '—' }}
                            </dd>
                        </div>

                        <div
                            v-if="subscription.price"
                            class="flex justify-between gap-3"
                        >
                            <dt class="text-ink-muted">Price</dt>
                            <dd class="font-medium text-ink">
                                {{ subscription.currency }}
                                {{ (subscription.price / 100).toFixed(2) }}
                                <span class="font-normal text-ink-muted">
                                    per month
                                </span>
                            </dd>
                        </div>

                        <div
                            v-if="subscription.grace_days_remaining !== null"
                            class="flex justify-between gap-3"
                        >
                            <dt class="text-ink-muted">Days to fix the payment</dt>
                            <dd class="font-medium text-danger-700">
                                {{ subscription.grace_days_remaining }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <button
                            v-if="! entitlements.is_premium && trial_days > 0"
                            type="button"
                            class="btn-primary"
                            :disabled="subscribeForm.processing"
                            @click="subscribe('premium')"
                        >
                            Start the {{ trial_days }}-day trial
                        </button>

                        <button
                            v-if="subscription && ! subscription.is_cancelled"
                            type="button"
                            class="btn-secondary"
                            :disabled="cancelForm.processing"
                            @click="cancel"
                        >
                            Cancel subscription
                        </button>

                        <p
                            v-if="stillRunning"
                            class="text-sm text-ink-muted"
                        >
                            You have cancelled, and Premium stays on until the
                            period you paid for ends.
                        </p>

                        <p
                            v-else-if="subscription?.is_cancelled"
                            class="text-sm text-ink-muted"
                        >
                            This subscription has ended.
                        </p>
                    </div>
                </div>

                <!-- The receipts. -->
                <h2 class="section-title mt-8 mb-3">Receipts</h2>

                <EmptyState
                    v-if="events.data.length === 0"
                    title="Nothing charged yet"
                    description="Every payment and every change to your subscription is written down here."
                >
                    <template #icon>
                        <svg
                            class="h-5 w-5"
                            stroke="currentColor"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            />
                        </svg>
                    </template>
                </EmptyState>

                <ul
                    v-else
                    class="divide-y divide-line overflow-hidden rounded-card border border-line bg-surface-card"
                >
                    <li
                        v-for="event in events.data"
                        :key="event.id"
                        class="flex items-start justify-between gap-3 p-4"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">
                                {{ eventLabel(event) }}
                            </p>

                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ event.created_at }}
                                <span aria-hidden="true">·</span>
                                {{ statusLabel(event) }}
                            </p>

                            <p
                                v-if="event.note"
                                class="mt-1 text-xs text-ink-faint"
                            >
                                {{ event.note }}
                            </p>
                        </div>

                        <p
                            v-if="amountLabel(event)"
                            class="shrink-0 text-sm font-medium text-ink"
                        >
                            {{ amountLabel(event) }}
                        </p>
                    </li>
                </ul>

                <PaginationLinks
                    :paginator="events"
                    noun="billing events"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
