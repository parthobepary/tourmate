<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    guide: {
        type: Object,
        required: true,
    },
    services: {
        type: Array,
        default: () => [],
    },
    // The trips the traveller may attach the request to.
    tours: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    guide_service_id: '',
    tour_plan_id: '',
    travel_date: '',
    party_size: 1,
    message: '',
});

const open = ref(false);

const canSubmit = computed(() => form.message.trim() !== '' || form.guide_service_id !== '');

function submit() {
    form.post(route('guides.requests.store', props.guide.slug), {
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
        <h2 class="section-title">Ask this guide</h2>

        <p class="mt-1 text-sm text-ink-muted">
            A request, not a booking. Nothing is charged and nothing is
            reserved — the guide reads it and answers.
        </p>

        <button
            v-if="! open"
            type="button"
            class="btn-primary mt-4"
            @click="open = true"
        >
            Send a request
        </button>

        <form v-else class="mt-4 space-y-4" @submit.prevent="submit">
            <div v-if="services.length > 0">
                <label for="request-service" class="label">
                    What do you need?
                </label>

                <select
                    id="request-service"
                    v-model="form.guide_service_id"
                    class="input mt-1.5"
                >
                    <option value="">Anything they offer</option>

                    <option
                        v-for="service in services"
                        :key="service.id"
                        :value="service.id"
                    >
                        {{ service.title }}
                    </option>
                </select>
            </div>

            <div v-if="tours.length > 0">
                <label for="request-tour" class="label">
                    Which trip is this for?
                </label>

                <select
                    id="request-tour"
                    v-model="form.tour_plan_id"
                    class="input mt-1.5"
                >
                    <option value="">Not about a specific trip</option>

                    <option
                        v-for="tour in tours"
                        :key="tour.id"
                        :value="tour.id"
                    >
                        {{ tour.title }}
                    </option>
                </select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="request-date" class="label">
                        When?
                    </label>

                    <input
                        id="request-date"
                        v-model="form.travel_date"
                        type="date"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="request-size" class="label">
                        How many people?
                    </label>

                    <input
                        id="request-size"
                        v-model.number="form.party_size"
                        type="number"
                        min="1"
                        max="100"
                        class="input mt-1.5"
                    >
                </div>
            </div>

            <div>
                <label for="request-message" class="label">
                    What would you like to do?
                </label>

                <textarea
                    id="request-message"
                    v-model="form.message"
                    rows="4"
                    maxlength="1000"
                    placeholder="Where you are going, what you would like to see, anything the guide should know."
                    class="input mt-1.5"
                />

                <p v-if="form.errors.message" class="hint text-danger-600">
                    {{ form.errors.message }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    class="btn-primary"
                    :disabled="form.processing || ! canSubmit"
                >
                    Send the request
                </button>

                <button
                    type="button"
                    class="btn-ghost"
                    @click="open = false"
                >
                    Cancel
                </button>
            </div>
        </form>
    </div>
</template>
