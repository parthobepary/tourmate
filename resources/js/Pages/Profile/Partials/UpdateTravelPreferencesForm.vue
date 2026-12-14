<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // The preferences as they are already set, so the form is seeded
    // with them rather than starting blank.
    preferences: {
        type: Object,
        default: () => ({}),
    },
    travelStyles: {
        type: Object,
        default: () => ({}),
    },
    paces: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    // Inertia cannot send files over PATCH, so the request is posted with
    // a spoofed method instead.
    _method: 'patch',
    travel_style: props.preferences?.travel_style ?? '',
    pace: props.preferences?.pace ?? '',
    budget_min: props.preferences?.budget_min ?? '',
    budget_max: props.preferences?.budget_max ?? '',
    discoverable: props.preferences?.discoverable ?? true,
    // The interests are typed as a comma-separated list, because there
    // is no fixed list of them — the traveller names what they are into.
    interests: (props.preferences?.interests ?? []).join(', '),
});

/**
 * The budget as the form holds it.
 *
 * The amount is stored in minor units — paisa — but a person types
 * taka, so the field shows taka and the value is scaled on the way in.
 */
const budgetMin = computed({
    get() {
        const value = Number(form.budget_min);

        return form.budget_min === '' || Number.isNaN(value)
            ? ''
            : value / 100;
    },
    set(value) {
        form.budget_min =
            value === '' || value === null
                ? ''
                : Math.round(Number(value) * 100);
    },
});

const budgetMax = computed({
    get() {
        const value = Number(form.budget_max);

        return form.budget_max === '' || Number.isNaN(value)
            ? ''
            : value / 100;
    },
    set(value) {
        form.budget_max =
            value === '' || value === null
                ? ''
                : Math.round(Number(value) * 100);
    },
});

function submit() {
    form.post(route('profile.update'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-semibold text-ink">
                Travel preferences
            </h2>

            <p class="mt-1 text-sm text-ink-muted">
                These are what other travellers see when they look you up as
                somebody to go with. Everything here is a choice about
                <em>how</em> you travel — never anything about who you are.
            </p>
        </header>

        <form @submit.prevent="submit" class="mt-6 space-y-6">
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <InputLabel for="travel_style" value="Travel style" />

                    <select
                        id="travel_style"
                        v-model="form.travel_style"
                        class="input mt-1.5"
                    >
                        <option value="">No preference</option>

                        <option
                            v-for="(label, value) in travelStyles"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </select>

                    <InputError class="mt-2" :message="form.errors.travel_style" />
                </div>

                <div>
                    <InputLabel for="pace" value="Pace" />

                    <select
                        id="pace"
                        v-model="form.pace"
                        class="input mt-1.5"
                    >
                        <option value="">No preference</option>

                        <option
                            v-for="(label, value) in paces"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </select>

                    <InputError class="mt-2" :message="form.errors.pace" />
                </div>

                <div>
                    <InputLabel for="budget_min" value="Minimum budget (BDT)" />

                    <input
                        id="budget_min"
                        v-model="budgetMin"
                        type="number"
                        min="0"
                        step="500"
                        placeholder="Any"
                        class="input mt-1.5"
                    >

                    <p class="hint">
                        Shown as a band, not a figure.
                    </p>

                    <InputError class="mt-2" :message="form.errors.budget_min" />
                </div>

                <div>
                    <InputLabel for="budget_max" value="Maximum budget (BDT)" />

                    <input
                        id="budget_max"
                        v-model="budgetMax"
                        type="number"
                        min="0"
                        step="500"
                        placeholder="Any"
                        class="input mt-1.5"
                    >

                    <InputError class="mt-2" :message="form.errors.budget_max" />
                </div>
            </div>

            <div>
                <InputLabel for="interests" value="Interests" />

                <input
                    id="interests"
                    v-model="form.interests"
                    type="text"
                    maxlength="500"
                    placeholder="Photography, hiking, street food, history"
                    class="input mt-1.5"
                >

                <p class="hint">
                    Separate them with commas. Travellers filter the directory
                    by these, so a word you would not search for is a word
                    that will not find you.
                </p>

                <InputError class="mt-2" :message="form.errors.interests" />
            </div>

            <!-- The one switch that takes the traveller out of the
                 directory entirely. -->
            <label
                class="flex cursor-pointer items-start gap-3 rounded-lg border border-line p-4 transition-colors hover:bg-surface-sunken"
            >
                <input
                    v-model="form.discoverable"
                    type="checkbox"
                    class="mt-0.5 rounded border-line text-brand-600 focus:ring-brand-500"
                >

                <span>
                    <span class="block text-sm font-medium text-ink">
                        Show me in the traveller directory
                    </span>

                    <span class="mt-0.5 block text-sm text-ink-muted">
                        Turn this off and nobody can find you as a travel
                        partner. Your trips and posts stay visible as they
                        are.
                    </span>
                </span>
            </label>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">
                    {{ form.processing ? 'Saving…' : 'Save preferences' }}
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-ink-muted"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
