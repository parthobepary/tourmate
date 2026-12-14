<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    guide: {
        type: Object,
        required: true,
    },
    languages: {
        type: Object,
        default: () => ({}),
    },
    specialities: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    name: props.guide.name,
    bio: props.guide.bio ?? '',
    photo_url: props.guide.photo_url ?? '',
    languages: [...(props.guide.language_keys ?? [])],
    destinations: [...(props.guide.destinations ?? [])],
    specialities: [...(props.guide.speciality_keys ?? [])],
    years_experience: props.guide.years_experience ?? 0,
    phone: props.guide.phone ?? '',
    email: props.guide.email ?? '',
    whatsapp: props.guide.whatsapp ?? '',
    // The rate is edited in raw units (paisa), because a form field
    // needs a number. The display strings are for reading.
    rate_min: props.guide.rate_min ?? 0,
    rate_max: props.guide.rate_max ?? 0,
    currency: props.guide.currency ?? 'BDT',
});

/**
 * The rate in the form's own units.
 *
 * The rate is stored in paisa — integer minor units — so money is never
 * a float. The form shows taka, so it divides on the way in and
 * multiplies on the way out.
 */
const rateMinTaka = computed({
    get: () => (Number(form.rate_min || 0) / 100).toFixed(0),
    set: (value) => { form.rate_min = Math.round(Number(value || 0) * 100); },
});

const rateMaxTaka = computed({
    get: () => (Number(form.rate_max || 0) / 100).toFixed(0),
    set: (value) => { form.rate_max = Math.round(Number(value || 0) * 100); },
});

const destinationsText = computed({
    get: () => (form.destinations ?? []).join(', '),
    set: (value) => {
        form.destinations = value
            .split(',')
            .map((entry) => entry.trim())
            .filter((entry) => entry !== '');
    },
});

function toggle(list, value) {
    const index = list.indexOf(value);

    if (index === -1) {
        list.push(value);
    } else {
        list.splice(index, 1);
    }
}

function submit() {
    form.patch(route('guides.owner.update', props.guide.slug));
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">Your details</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="owner-name" class="label">Name</label>

                    <input
                        id="owner-name"
                        v-model="form.name"
                        type="text"
                        class="input mt-1.5"
                    >

                    <p v-if="form.errors.name" class="hint text-danger-600">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <label for="owner-bio" class="label">
                        About you
                    </label>

                    <textarea
                        id="owner-bio"
                        v-model="form.bio"
                        rows="4"
                        maxlength="3000"
                        placeholder="What you show people, how long you have been doing it, what you like about this area."
                        class="input mt-1.5"
                    />

                    <p v-if="form.errors.bio" class="hint text-danger-600">
                        {{ form.errors.bio }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <label for="owner-photo" class="label">
                        Photo URL
                    </label>

                    <input
                        id="owner-photo"
                        v-model="form.photo_url"
                        type="url"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="owner-years" class="label">
                        Years of experience
                    </label>

                    <input
                        id="owner-years"
                        v-model.number="form.years_experience"
                        type="number"
                        min="0"
                        max="80"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="owner-destinations" class="label">
                        Where you work
                    </label>

                    <input
                        id="owner-destinations"
                        v-model="destinationsText"
                        type="text"
                        placeholder="Sreemangal, Chattogram"
                        class="input mt-1.5"
                    >

                    <p class="hint">
                        Separate them with commas.
                    </p>
                </div>
            </div>
        </div>

        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">Languages</h2>

            <p class="hint mt-1">
                The languages you can actually talk to a traveller in.
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    v-for="(label, value) in languages"
                    :key="value"
                    type="button"
                    class="pill transition-colors"
                    :class="form.languages.includes(value)
                        ? 'bg-brand-50 text-brand-700 ring-brand-100'
                        : 'bg-surface-sunken text-ink-muted ring-line'"
                    @click="toggle(form.languages, value)"
                >
                    {{ label }}
                </button>
            </div>
        </div>

        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">What you are known for</h2>

            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    v-for="(label, value) in specialities"
                    :key="value"
                    type="button"
                    class="pill transition-colors"
                    :class="form.specialities.includes(value)
                        ? 'bg-brand-50 text-brand-700 ring-brand-100'
                        : 'bg-surface-sunken text-ink-muted ring-line'"
                    @click="toggle(form.specialities, value)"
                >
                    {{ label }}
                </button>
            </div>
        </div>

        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">Contact</h2>

            <p class="hint mt-1">
                These are only shown to a traveller once you have accepted
                their request. Nobody else can read them.
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="owner-phone" class="label">Phone</label>

                    <input
                        id="owner-phone"
                        v-model="form.phone"
                        type="tel"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="owner-whatsapp" class="label">WhatsApp</label>

                    <input
                        id="owner-whatsapp"
                        v-model="form.whatsapp"
                        type="tel"
                        class="input mt-1.5"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="owner-email" class="label">Email</label>

                    <input
                        id="owner-email"
                        v-model="form.email"
                        type="email"
                        class="input mt-1.5"
                    >

                    <p v-if="form.errors.email" class="hint text-danger-600">
                        {{ form.errors.email }}
                    </p>
                </div>
            </div>
        </div>

        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">Your rate</h2>

            <p class="hint mt-1">
                A rate is only shown to travellers once a moderator has
                checked it. If you change it here, it goes back into the
                queue for another check.
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="owner-rate-min" class="label">
                        From (BDT)
                    </label>

                    <input
                        id="owner-rate-min"
                        v-model="rateMinTaka"
                        type="number"
                        min="0"
                        step="100"
                        class="input mt-1.5"
                    >
                </div>

                <div>
                    <label for="owner-rate-max" class="label">
                        To (BDT)
                    </label>

                    <input
                        id="owner-rate-max"
                        v-model="rateMaxTaka"
                        type="number"
                        min="0"
                        step="100"
                        class="input mt-1.5"
                    >
                </div>
            </div>

            <p v-if="form.errors.rate_min || form.errors.rate_max" class="hint text-danger-600">
                {{ form.errors.rate_min ?? form.errors.rate_max }}
            </p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary" :disabled="form.processing">
                Save
            </button>
        </div>
    </form>
</template>
