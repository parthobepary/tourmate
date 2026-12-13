<script setup>
import RepeatingFieldList from '@/Components/RepeatingFieldList.vue';

const rows = defineModel({ type: Array, required: true });
const errors = defineModel('errors', { type: Object, default: () => ({}) });
</script>

<template>
    <RepeatingFieldList
        v-model="rows"
        v-model:errors="errors"
        field="places"
        error-prefix="places"
        label="Add a place"
        placeholder="Where will you go?"
        :blank="{ name: '', note: '' }"
    >
        <template #default="{ row, index, error, remove }">
            <div class="flex items-start gap-2">
                <div class="min-w-0 flex-1 space-y-2">
                    <input
                        v-model="row.name"
                        type="text"
                        maxlength="200"
                        placeholder="Where will you go?"
                        class="input"
                        :class="error('name') ? 'border-danger-600' : ''"
                    >

                    <p v-if="error('name')" class="text-xs text-danger-600">
                        {{ error('name') }}
                    </p>

                    <input
                        v-model="row.note"
                        type="text"
                        maxlength="500"
                        placeholder="Why it is worth a visit (optional)"
                        class="input"
                    >
                </div>

                <button
                    type="button"
                    class="btn-secondary shrink-0 px-2.5"
                    :aria-label="`Remove place ${index + 1}`"
                    @click="remove"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </template>
    </RepeatingFieldList>
</template>
