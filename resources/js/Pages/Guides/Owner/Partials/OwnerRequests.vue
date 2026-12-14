<script setup>
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    guide: {
        type: Object,
        required: true,
    },
    requests: {
        type: Array,
        default: () => [],
    },
});

// The request the guide is answering, and the note they are typing.
const answering = ref(null);
const response = ref('');

function open(request) {
    answering.value = request.id;
    response.value = '';
}

function close() {
    answering.value = null;
    response.value = '';
}

/**
 * Answer a request.
 *
 * @param {string} action 'accept' or 'decline'.
 * @param {object} request
 */
function respond(action, request) {
    router.post(
        route(`guides.owner.requests.${action}`, [props.guide.slug, request.id]),
        { response: response.value || null },
        {
            preserveScroll: true,
            onSuccess: close,
        },
    );
}
</script>

<template>
    <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
        <h2 class="section-title">Requests</h2>

        <p class="hint mt-1">
            A request is not a booking. Accepting one means you have said
            yes — the traveller can then see your contact details.
        </p>

        <div v-if="requests.length === 0" class="mt-4">
            <p class="text-sm text-ink-muted">
                No requests yet.
            </p>
        </div>

        <ul v-else class="mt-4 space-y-4">
            <li
                v-for="request in requests"
                :key="request.id"
                class="rounded-lg border border-line p-4"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink">
                            {{ request.traveller?.name ?? 'A traveller' }}
                        </p>

                        <p class="mt-0.5 text-xs text-ink-muted">
                            <template v-if="request.service">
                                {{ request.service }}
                            </template>

                            <template v-if="request.travel_date">
                                · {{ request.travel_date }}
                            </template>

                            <template v-if="request.party_size > 1">
                                · {{ request.party_size }} people
                            </template>
                        </p>
                    </div>

                    <span
                        class="pill shrink-0"
                        :class="{
                            'bg-amber-50 text-amber-700 ring-amber-100': request.status === 'requested',
                            'bg-success-50 text-success-700 ring-success-100': request.status === 'accepted',
                            'bg-danger-50 text-danger-700 ring-danger-100': request.status === 'declined',
                            'bg-surface-sunken text-ink-muted ring-line': request.status === 'completed',
                            'bg-surface-sunken text-ink-muted ring-line': request.status === 'cancelled',
                        }"
                    >
                        {{ request.status_label }}
                    </span>
                </div>

                <p
                    v-if="request.message"
                    class="mt-3 whitespace-pre-line text-sm text-ink"
                >
                    {{ request.message }}
                </p>

                <p
                    v-if="request.response"
                    class="mt-2 rounded-lg bg-surface-sunken p-3 text-sm text-ink-muted"
                >
                    Your reply: {{ request.response }}
                </p>

                <!-- The guide answers here. -->
                <div v-if="request.status === 'requested'" class="mt-4">
                    <button
                        v-if="answering !== request.id"
                        type="button"
                        class="btn-secondary"
                        @click="open(request)"
                    >
                        Answer
                    </button>

                    <div v-else class="space-y-3">
                        <div>
                            <label
                                :for="`response-${request.id}`"
                                class="label"
                            >
                                Your reply
                            </label>

                            <textarea
                                :id="`response-${request.id}`"
                                v-model="response"
                                rows="3"
                                maxlength="1000"
                                placeholder="Say yes and when you are free, or say why not."
                                class="input mt-1.5"
                            />
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                class="btn-primary"
                                @click="respond('accept', request)"
                            >
                                Accept
                            </button>

                            <button
                                type="button"
                                class="btn-secondary"
                                @click="respond('decline', request)"
                            >
                                Decline
                            </button>

                            <button type="button" class="btn-ghost" @click="close">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</template>
