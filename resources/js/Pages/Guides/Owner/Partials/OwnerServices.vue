<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    guide: {
        type: Object,
        required: true,
    },
    services: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    title: '',
    description: '',
    duration_minutes: 120,
    group_size: 6,
    price_min: 0,
    price_max: 0,
    currency: 'BDT',
});

const adding = ref(false);

function reset() {
    form.reset();
    form.price_min = 0;
    form.price_max = 0;
    form.duration_minutes = 120;
    form.group_size = 6;
    adding.value = false;
}

function store() {
    form.post(route('guides.owner.services.store', props.guide.slug), {
        onSuccess: reset,
    });
}

function update(service) {
    const update = useForm({
        title: service.title,
        description: service.description ?? '',
        duration_minutes: service.duration_minutes ?? 120,
        group_size: service.group_size ?? 6,
        price_min: service.price_min ?? 0,
        price_max: service.price_max ?? 0,
        currency: service.currency ?? 'BDT',
    });

    update.patch(
        route('guides.owner.services.update', [props.guide.slug, service.id]),
    );
}

function destroy(service) {
    if (! confirm('Remove this service?')) {
        return;
    }

    const remove = useForm({});

    remove.delete(route('guides.owner.services.destroy', [props.guide.slug, service.id]));
}
</script>

<template>
    <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
        <div class="flex items-center justify-between gap-3">
            <h2 class="section-title">What you offer</h2>

            <button
                v-if="! adding"
                type="button"
                class="btn-secondary"
                @click="adding = true"
            >
                Add a service
            </button>
        </div>

        <p class="hint mt-1">
            A price is only shown once a moderator has checked it, the same
            as your rate.
        </p>

        <form
            v-if="adding"
            class="mt-4 space-y-4 border-t border-line pt-4"
            @submit.prevent="store"
        >
            <div>
                <label for="service-title" class="label">Title</label>

                <input
                    id="service-title"
                    v-model="form.title"
                    type="text"
                    placeholder="Sreemangal tea-garden walk"
                    class="input mt-1.5"
                >

                <p v-if="form.errors.title" class="hint text-danger-600">
                    {{ form.errors.title }}
                </p>
            </div>

            <div>
                <label for="service-description" class="label">
                    What happens on it?
                </label>

                <textarea
                    id="service-description"
                    v-model="form.description"
                    rows="3"
                    maxlength="2000"
                    class="input mt-1.5"
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="service-duration" class="label">
                        Minutes
                    </label>

                    <input
                        id="service-duration"
                        v-model.number="form.duration_minutes"
                        type="number"
                        min="15"
                        max="10080"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="service-size" class="label">
                        Up to (people)
                    </label>

                    <input
                        id="service-size"
                        v-model.number="form.group_size"
                        type="number"
                        min="1"
                        max="100"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="service-price-min" class="label">
                        From (BDT)
                    </label>

                    <input
                        id="service-price-min"
                        v-model.number="form.price_min"
                        type="number"
                        min="0"
                        step="100"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="service-price-max" class="label">
                        To (BDT)
                    </label>

                    <input
                        id="service-price-max"
                        v-model.number="form.price_max"
                        type="number"
                        min="0"
                        step="100"
                        class="input mt-1.5"
                    >
                </div>
            </div>

            <p class="hint">
                The prices are entered in taka. The app stores them in
                paisa, so a price is never a rounded fraction.
            </p>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn-primary" :disabled="form.processing">
                    Add
                </button>

                <button type="button" class="btn-ghost" @click="reset">
                    Cancel
                </button>
            </div>
        </form>

        <ul v-if="services.length > 0" class="mt-4 space-y-4">
            <li
                v-for="service in services"
                :key="service.id"
                class="rounded-lg border border-line p-4"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-ink">
                            {{ service.title }}
                        </h3>

                        <p class="mt-1 text-xs text-ink-muted">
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

                        <p class="mt-1 text-xs text-ink-faint">
                            <template v-if="service.price_verified">
                                Price checked
                                <template v-if="service.price_verified_at">
                                    on {{ service.price_verified_at }}
                                </template>
                            </template>

                            <template v-else>
                                Price not checked — it is not shown to travellers
                            </template>
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <button type="button" class="btn-ghost" @click="update(service)">
                            Save
                        </button>

                        <button type="button" class="btn-ghost text-danger-600" @click="destroy(service)">
                            Remove
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <p v-else class="mt-4 text-sm text-ink-muted">
            You have not added a service yet.
        </p>
    </div>
</template>
