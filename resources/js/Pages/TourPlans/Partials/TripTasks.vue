<script setup>
import Card from '@/Components/Card.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * Who is doing what.
 *
 * A job can be claimed by one person at a time. The first claim wins —
 * if somebody else has already got it, the server refuses and this list
 * is refreshed from the broadcast.
 */
const props = defineProps({
    tasks: { type: Array, default: () => [] },
    tourSlug: { type: String, required: true },
    canParticipate: { type: Boolean, default: false },
    // The person reading the page.
    currentUserId: { type: Number, default: null },
});

const busy = ref(null);

const openTasks = computed(() => props.tasks.filter((task) => ! task.is_done));
const doneTasks = computed(() => props.tasks.filter((task) => task.is_done));

function send(task, values) {
    if (busy.value !== null) {
        return;
    }

    busy.value = task.id;

    router.patch(
        route('tours.tasks.update', [props.tourSlug, task.id]),
        values,
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = null;
            },
        },
    );
}

function claim(task) {
    send(task, { assigned_to: props.currentUserId });
}

function release(task) {
    send(task, { assigned_to: null });
}

function toggleDone(task) {
    send(task, { is_done: ! task.is_done });
}

function isMine(task) {
    return task.assigned_to !== null && task.assigned_to === props.currentUserId;
}
</script>

<template>
    <Card v-if="tasks.length">
        <div class="flex items-center justify-between gap-3">
            <h2 class="section-title">Who does what</h2>

            <span class="text-xs font-medium text-ink-muted">
                {{ doneTasks.length }} of {{ tasks.length }} done
            </span>
        </div>

        <ul class="mt-4 space-y-2">
            <li
                v-for="task in tasks"
                :key="task.id"
                class="rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <div class="flex items-start gap-3">
                    <button
                        type="button"
                        class="tick mt-0.5"
                        :class="task.is_done ? 'tick-done' : ''"
                        :disabled="! canParticipate || busy !== null"
                        :aria-label="task.is_done ? `Mark ${task.title} as not done` : `Mark ${task.title} as done`"
                        :aria-pressed="task.is_done"
                        @click="toggleDone(task)"
                    >
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>

                    <div class="min-w-0 flex-1">
                        <p
                            class="text-sm font-medium"
                            :class="task.is_done ? 'text-ink-faint line-through' : 'text-ink'"
                        >
                            {{ task.title }}
                        </p>

                        <p
                            v-if="task.note"
                            class="mt-0.5 text-xs text-ink-muted"
                        >
                            {{ task.note }}
                        </p>

                        <p
                            v-if="task.due_date"
                            class="mt-0.5 text-xs text-ink-faint"
                        >
                            Due {{ task.due_date }}
                        </p>

                        <!-- Who has it. -->
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span
                                v-if="task.assignee"
                                class="inline-flex items-center gap-1.5 rounded-full bg-surface-card px-2 py-1 text-xs font-medium text-ink ring-1 ring-inset ring-line"
                            >
                                <UserAvatar
                                    :url="task.assignee.avatar_url"
                                    :initials="task.assignee.initials"
                                    :name="task.assignee.name"
                                    size="sm"
                                />

                                {{ isMine(task) ? 'You' : task.assignee.name }}
                            </span>

                            <span
                                v-else
                                class="text-xs text-ink-faint"
                            >
                                Nobody yet
                            </span>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <button
                            v-if="canParticipate && ! task.is_done"
                            type="button"
                            :disabled="busy !== null"
                            class="inline-flex min-h-[2rem] items-center rounded-lg border border-line bg-surface-card px-2.5 text-xs font-semibold text-ink transition-colors hover:bg-surface-sunken disabled:cursor-not-allowed disabled:opacity-50"
                            @click="isMine(task) ? release(task) : claim(task)"
                        >
                            {{ isMine(task) ? 'Release' : 'Claim' }}
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <p
            v-if="! canParticipate"
            class="mt-3 text-xs text-ink-faint"
        >
            Join the trip to claim a job.
        </p>
    </Card>
</template>
