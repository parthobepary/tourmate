<script setup>
import RepeatingFieldList from '@/Components/RepeatingFieldList.vue';

const rows = defineModel({ type: Array, required: true });
const errors = defineModel('errors', { type: Object, default: () => ({}) });
</script>

<template>
    <RepeatingFieldList
        v-model="rows"
        v-model:errors="errors"
        field="checklist"
        error-prefix="checklist"
        label="Add an item"
        placeholder="What needs doing?"
        :blank="{ title: '', note: '' }"
    >
        <template #default="{ row, index, error, remove }">
            <div class="flex items-start gap-2">
                <div class="min-w-0 flex-1 space-y-2">
                    <input
                        v-model="row.title"
                        type="text"
                        maxlength="200"
                        :placeholder="'What needs doing?'"
                        class="input"
                        :class="error('title') ? 'border-danger-600' : ''"
                    >

                    <p v-if="error('title')" class="text-xs text-danger-600">
                        {{ error('title') }}
                    </p>

                    <input
                        v-model="row.note"
                        type="text"
                        maxlength="500"
                        placeholder="A note (optional)"
                        class="input"
                    >
                </div>

                <button
                    type="button"
                    class="btn-secondary shrink-0 px-2.5"
                    :aria-label="`Remove item ${index + 1}`"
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
