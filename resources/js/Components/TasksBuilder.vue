<script setup>
import RepeatingFieldList from '@/Components/RepeatingFieldList.vue';

const props = defineProps({
    // The people who may be given a job — the trip's planners.
    planners: { type: Array, default: () => [] },
});

const rows = defineModel({ type: Array, required: true });
const errors = defineModel('errors', { type: Object, default: () => ({}) });
</script>

<template>
    <RepeatingFieldList
        v-model="rows"
        v-model:errors="errors"
        field="tasks"
        error-prefix="tasks"
        label="Add a job"
        placeholder="Who is doing what?"
        :blank="{ title: '', note: '', assigned_to: null, due_date: '' }"
    >
        <template #default="{ row, index, error, remove }">
            <div class="space-y-2">
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1 space-y-2">
                        <input
                            v-model="row.title"
                            type="text"
                            maxlength="200"
                            placeholder="What needs doing?"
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
                        :aria-label="`Remove job ${index + 1}`"
                        @click="remove"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="grid gap-2 sm:grid-cols-2">
                    <div>
                        <label class="label" :for="`task-assignee-${index}`">Who</label>

                        <select
                            :id="`task-assignee-${index}`"
                            v-model="row.assigned_to"
                            class="input"
                        >
                            <option :value="null">Anyone</option>

                            <option
                                v-for="planner in planners"
                                :key="planner.id"
                                :value="planner.id"
                            >
                                {{ planner.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="label" :for="`task-due-${index}`">By when</label>

                        <input
                            :id="`task-due-${index}`"
                            v-model="row.due_date"
                            type="date"
                            class="input"
                        >
                    </div>
                </div>
            </div>
        </template>
    </RepeatingFieldList>
</template>
