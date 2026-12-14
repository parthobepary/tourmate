<script setup>
defineProps({
    filters: {
        type: Object,
        required: true,
    },
    destinations: {
        type: Array,
        default: () => [],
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

const emit = defineEmits(['apply', 'set', 'reset']);
</script>

<template>
    <form
        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
        @submit.prevent="emit('apply')"
    >
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="guide-destination" class="label">Destination</label>

                <select
                    id="guide-destination"
                    class="input mt-1.5"
                    :value="filters.destination ?? ''"
                    @change="emit('set', 'destination', $event.target.value)"
                >
                    <option value="">Anywhere</option>

                    <option
                        v-for="destination in destinations"
                        :key="destination"
                        :value="destination"
                    >
                        {{ destination }}
                    </option>
                </select>
            </div>

            <div>
                <label for="guide-language" class="label">Language</label>

                <select
                    id="guide-language"
                    class="input mt-1.5"
                    :value="filters.language ?? ''"
                    @change="emit('set', 'language', $event.target.value)"
                >
                    <option value="">Any language</option>

                    <option
                        v-for="(label, value) in languages"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>

            <div>
                <label for="guide-speciality" class="label">Speciality</label>

                <select
                    id="guide-speciality"
                    class="input mt-1.5"
                    :value="filters.speciality ?? ''"
                    @change="emit('set', 'speciality', $event.target.value)"
                >
                    <option value="">Any speciality</option>

                    <option
                        v-for="(label, value) in specialities"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>

            <div>
                <label for="guide-max-rate" class="label">
                    Maximum rate (BDT)
                </label>

                <input
                    id="guide-max-rate"
                    type="number"
                    min="0"
                    step="500"
                    placeholder="Any rate"
                    class="input mt-1.5"
                    :value="filters.max_rate ?? ''"
                    @input="emit('set', 'max_rate', $event.target.value)"
                >

                <!-- A guide whose rate has not been checked cannot be
                     ruled out by a budget, so the filter says so rather
                     than pretending the number is exact. -->
                <p class="hint">
                    Only checked rates are compared. Guides who have not
                    been asked for their rate still show.
                </p>
            </div>

            <div>
                <label for="guide-min-experience" class="label">
                    Minimum experience (years)
                </label>

                <input
                    id="guide-min-experience"
                    type="number"
                    min="0"
                    max="80"
                    placeholder="Any experience"
                    class="input mt-1.5"
                    :value="filters.min_experience ?? ''"
                    @input="emit('set', 'min_experience', $event.target.value)"
                >
            </div>
        </div>

        <div
            class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4"
        >
            <button
                type="button"
                class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                @click="emit('reset')"
            >
                Clear all filters
            </button>

            <button type="submit" class="btn-primary">
                Search
            </button>
        </div>
    </form>
</template>
