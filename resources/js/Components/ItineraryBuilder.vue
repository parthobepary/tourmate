<script setup>
import { computed } from 'vue';
import RepeatingFieldList from '@/Components/RepeatingFieldList.vue';

const rows = defineModel({ type: Array, required: true });
const errors = defineModel('errors', { type: Object, default: () => ({}) });

// The days run from one, so a new row picks the next free number.
const nextDay = computed(() => {
    const highest = rows.value.reduce(
        (top, row) => Math.max(top, Number(row.day_number) || 0),
        0,
    );

    return highest + 1;
});
</script>

<template>
    <RepeatingFieldList
        v-model="rows"
        v-model:errors="errors"
        field="itinerary"
        error-prefix="itinerary"
        label="Add a day"
        placeholder="What are you doing that day?"
        :blank="{ day_number: nextDay, title: '', description: '', place: '' }"
    >
        <template #default="{ row, index, error, remove }">
            <div class="space-y-2">
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="grid gap-2 sm:grid-cols-[5rem_1fr]">
                            <div>
                                <label class="label" :for="`day-number-${index}`">Day</label>

                                <input
                                    :id="`day-number-${index}`"
                                    v-model.number="row.day_number"
                                    type="number"
                                    min="1"
                                    max="60"
                                    class="input"
                                    :class="error('day_number') ? 'border-danger-600' : ''"
                                >
                            </div>

                            <div>
                                <label class="label" :for="`day-title-${index}`">Heading</label>

                                <input
                                    :id="`day-title-${index}`"
                                    v-model="row.title"
                                    type="text"
                                    maxlength="200"
                                    placeholder="What are you doing that day?"
                                    class="input"
                                    :class="error('title') ? 'border-danger-600' : ''"
                                >
                            </div>
                        </div>

                        <p v-if="error('day_number')" class="text-xs text-danger-600">
                            {{ error('day_number') }}
                        </p>

                        <p v-if="error('title')" class="text-xs text-danger-600">
                            {{ error('title') }}
                        </p>

                        <input
                            v-model="row.place"
                            type="text"
                            maxlength="200"
                            placeholder="Where (optional)"
                            class="input"
                        >

                        <textarea
                            v-model="row.description"
                            rows="2"
                            maxlength="1000"
                            placeholder="The plan for the day (optional)"
                            class="input"
                        />
                    </div>

                    <button
                        type="button"
                        class="btn-secondary shrink-0 px-2.5"
                        :aria-label="`Remove day ${index + 1}`"
                        @click="remove"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
    </RepeatingFieldList>
</template>
