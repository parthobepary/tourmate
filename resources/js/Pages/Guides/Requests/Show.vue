<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { useForm } from '@inertiajs/vue3';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    bookingRequest: {
        type: Object,
        required: true,
    },
    history: {
        type: Array,
        default: () => [],
    },
    // Whether this traveller may write a review. The server decides it
    // from the request's own state — a prop the browser cannot change.
    canReview: {
        type: Boolean,
        default: false,
    },
});

const cancelling = ref(false);
const cancelReason = ref('');

function cancel() {
    router.post(
        route('guides.requests.cancel', props.bookingRequest.id),
        { reason: cancelReason.value || null },
        {
            preserveScroll: true,
            onSuccess: () => {
                cancelling.value = false;
                cancelReason.value = '';
            },
        },
    );
}

function complete() {
    router.post(
        route('guides.requests.complete', props.bookingRequest.id),
        {},
        { preserveScroll: true },
    );
}

const review = useForm({
    rating: 5,
    body: '',
});

function submitReview() {
    review.post(route('guides.requests.review.store', props.bookingRequest.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Your guide request" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="bookingRequest.guide?.name ?? 'Your guide request'"
                description="What you asked, what the guide said, and what happened."
                width="max-w-3xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl space-y-6 page-gutter">
                <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-ink-muted">Status</p>

                            <p class="mt-0.5 text-base font-semibold text-ink">
                                {{ bookingRequest.status_label }}
                            </p>
                        </div>

                        <Link
                            :href="route('guides.show', bookingRequest.guide?.slug)"
                            class="btn-secondary"
                        >
                            See the guide
                        </Link>
                    </div>

                    <dl class="mt-5 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                        <div v-if="bookingRequest.service">
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                What you asked for
                            </dt>

                            <dd class="mt-1 text-sm text-ink">
                                {{ bookingRequest.service }}
                            </dd>
                        </div>

                        <div v-if="bookingRequest.travel_date">
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                When
                            </dt>

                            <dd class="mt-1 text-sm text-ink">
                                {{ bookingRequest.travel_date }}
                            </dd>
                        </div>

                        <div v-if="bookingRequest.party_size">
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                How many
                            </dt>

                            <dd class="mt-1 text-sm text-ink">
                                {{ bookingRequest.party_size }}
                            </dd>
                        </div>

                        <div v-if="bookingRequest.tour">
                            <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                Trip
                            </dt>

                            <dd class="mt-1 text-sm text-ink">
                                {{ bookingRequest.tour.title }}
                            </dd>
                        </div>
                    </dl>

                    <div v-if="bookingRequest.message" class="mt-5 border-t border-line pt-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Your message
                        </p>

                        <p class="mt-1 whitespace-pre-line text-sm text-ink">
                            {{ bookingRequest.message }}
                        </p>
                    </div>

                    <div
                        v-if="bookingRequest.response"
                        class="mt-5 rounded-lg bg-surface-sunken p-4"
                    >
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                            The guide's reply
                        </p>

                        <p class="mt-1 whitespace-pre-line text-sm text-ink">
                            {{ bookingRequest.response }}
                        </p>
                    </div>

                    <div
                        v-if="bookingRequest.cancellation_reason"
                        class="mt-5 rounded-lg bg-surface-sunken p-4"
                    >
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Why it was cancelled
                        </p>

                        <p class="mt-1 text-sm text-ink">
                            {{ bookingRequest.cancellation_reason }}
                        </p>
                    </div>
                </div>

                <!-- The traveller may mark the job done, and only the
                     traveller may. That is what earns the right to
                     review. -->
                <div
                    v-if="bookingRequest.status === 'accepted'"
                    class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                >
                    <h2 class="section-title">Has the job been done?</h2>

                    <p class="mt-1 text-sm text-ink-muted">
                        Marking it done is what lets you leave a review.
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button type="button" class="btn-primary" @click="complete">
                            Yes, it was done
                        </button>

                        <button
                            v-if="! cancelling"
                            type="button"
                            class="btn-ghost"
                            @click="cancelling = true"
                        >
                            Cancel the request
                        </button>
                    </div>

                    <div v-if="cancelling" class="mt-4 space-y-3">
                        <div>
                            <label
                                for="cancel-reason"
                                class="label"
                            >
                                Why? (optional)
                            </label>

                            <textarea
                                id="cancel-reason"
                                v-model="cancelReason"
                                rows="3"
                                maxlength="1000"
                                class="input mt-1.5"
                            />
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" class="btn-danger" @click="cancel">
                                Cancel the request
                            </button>

                            <button
                                type="button"
                                class="btn-ghost"
                                @click="cancelling = false"
                            >
                                Keep it
                            </button>
                        </div>
                    </div>
                </div>

                <!-- The review. -->
                <div
                    v-if="canReview"
                    class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                >
                    <h2 class="section-title">Leave a review</h2>

                    <p class="mt-1 text-sm text-ink-muted">
                        Only travellers whose request was completed can review.
                    </p>

                    <form class="mt-4 space-y-4" @submit.prevent="submitReview">
                        <div>
                            <label for="review-rating" class="label">
                                How was it?
                            </label>

                            <select
                                id="review-rating"
                                v-model.number="review.rating"
                                class="input mt-1.5"
                            >
                                <option :value="5">5 — excellent</option>
                                <option :value="4">4 — good</option>
                                <option :value="3">3 — fine</option>
                                <option :value="2">2 — poor</option>
                                <option :value="1">1 — bad</option>
                            </select>
                        </div>

                        <div>
                            <label for="review-body" class="label">
                                What would you tell somebody else?
                            </label>

                            <textarea
                                id="review-body"
                                v-model="review.body"
                                rows="4"
                                maxlength="2000"
                                class="input mt-1.5"
                            />
                        </div>

                        <button
                            type="submit"
                            class="btn-primary"
                            :disabled="review.processing"
                        >
                            Post the review
                        </button>
                    </form>
                </div>

                <!-- The history. Every change to the request is
                     recorded, so the status can be read back. -->
                <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
                    <h2 class="section-title">What happened</h2>

                    <ol class="mt-4 space-y-4">
                        <li
                            v-for="event in history"
                            :key="event.id"
                            class="flex gap-3"
                        >
                            <div
                                class="mt-1 size-2 shrink-0 rounded-full bg-brand-500"
                                aria-hidden="true"
                            />

                            <div>
                                <p class="text-sm font-medium text-ink">
                                    {{ event.to_status_label }}
                                </p>

                                <p
                                    v-if="event.note"
                                    class="mt-0.5 text-sm text-ink-muted"
                                >
                                    {{ event.note }}
                                </p>

                                <p class="mt-0.5 text-xs text-ink-faint">
                                    <template v-if="event.actor?.name">
                                        {{ event.actor.name }}
                                        ·
                                    </template>

                                    <template v-if="event.created_at">
                                        {{ new Date(event.created_at).toLocaleString() }}
                                    </template>
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
