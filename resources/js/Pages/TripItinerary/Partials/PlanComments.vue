<script setup>
import Card from '@/Components/Card.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * The remarks on the trip's plan.
 *
 * A remark is talk about the plan. A suggestion is a proposed change —
 * "let's do the hike on day two" — and the planner can mark it dealt
 * with. The whole group may remark; only the planner closes a
 * suggestion.
 */
const props = defineProps({
    comments: { type: Array, default: () => [] },
    tourSlug: { type: String, required: true },
    canEdit: { type: Boolean, default: false },
    itinerary: { type: Array, default: () => [] },
});

const body = ref('');
const isSuggestion = ref(false);
const dayId = ref('');
const stopId = ref('');
const errors = ref({});
const saving = ref(false);

const open = computed(() => props.comments.filter((comment) => ! comment.is_resolved));
const closed = computed(() => props.comments.filter((comment) => comment.is_resolved));

/**
 * The stops of the chosen day, so a remark can be about one stop.
 */
const stops = computed(() => {
    if (! dayId.value) {
        return [];
    }

    const day = props.itinerary.find((item) => String(item.id) === String(dayId.value));

    return day?.stops ?? [];
});

function submit() {
    if (saving.value) {
        return;
    }

    saving.value = true;
    errors.value = {};

    router.post(
        route('tours.itinerary.comments.store', props.tourSlug),
        {
            body: body.value,
            is_suggestion: isSuggestion.value,
            tour_itinerary_day_id: dayId.value === '' ? null : dayId.value,
            itinerary_stop_id: stopId.value === '' ? null : stopId.value,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                body.value = '';
                isSuggestion.value = false;
                dayId.value = '';
                stopId.value = '';
            },
            onError: (received) => {
                errors.value = received;
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}

function toggleResolved(comment) {
    router.patch(
        route('tours.itinerary.comments.resolve', [props.tourSlug, comment.id]),
        { is_resolved: ! comment.is_resolved },
        { preserveScroll: true, preserveState: true },
    );
}

function remove(comment) {
    router.delete(
        route('tours.itinerary.comments.destroy', [props.tourSlug, comment.id]),
        { preserveScroll: true, preserveState: true },
    );
}

/**
 * The day a comment is about, by name.
 */
function dayLabel(comment) {
    if (! comment.day_id) {
        return null;
    }

    const day = props.itinerary.find((item) => item.id === comment.day_id);

    return day ? `Day ${day.day_number}` : null;
}
</script>

<template>
    <Card>
        <h2 class="section-title">Notes on the plan</h2>

        <p class="mt-1 text-sm text-ink-muted">
            Talk about the plan, or suggest a change to it.
        </p>

        <!-- The form. -->
        <form class="mt-4 space-y-3" @submit.prevent="submit">
            <div>
                <label for="comment-body" class="sr-only">
                    Your note
                </label>

                <textarea
                    id="comment-body"
                    v-model="body"
                    rows="3"
                    maxlength="2000"
                    placeholder="Could we move the hike to day two, so the first day is not so rushed?"
                    class="input"
                    :class="errors.body ? 'border-danger-600' : ''"
                />

                <p v-if="errors.body" class="mt-1 text-xs text-danger-600">
                    {{ errors.body }}
                </p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="comment-day" class="label">
                        About which day
                    </label>

                    <select
                        id="comment-day"
                        v-model="dayId"
                        class="input mt-1.5"
                        @change="stopId = ''"
                    >
                        <option value="">The whole trip</option>

                        <option
                            v-for="day in itinerary"
                            :key="day.id"
                            :value="day.id"
                        >
                            Day {{ day.day_number }} — {{ day.title }}
                        </option>
                    </select>
                </div>

                <div>
                    <label for="comment-stop" class="label">
                        About which stop
                    </label>

                    <select
                        id="comment-stop"
                        v-model="stopId"
                        class="input mt-1.5"
                        :disabled="! stops.length"
                    >
                        <option value="">Not a particular stop</option>

                        <option
                            v-for="stop in stops"
                            :key="stop.id"
                            :value="stop.id"
                        >
                            {{ stop.title }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="flex items-center gap-2 text-sm text-ink-muted">
                    <input
                        v-model="isSuggestion"
                        type="checkbox"
                        class="rounded border-line-strong text-brand-600 focus:ring-brand-500"
                    >

                    This is a suggestion
                </label>

                <button
                    type="submit"
                    class="btn-primary"
                    :disabled="saving"
                >
                    Add note
                </button>
            </div>
        </form>

        <!-- The notes. -->
        <ul
            v-if="open.length"
            class="mt-5 space-y-3"
        >
            <li
                v-for="comment in open"
                :key="comment.id"
                class="rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <div class="flex items-start gap-3">
                    <UserAvatar
                        :url="comment.user?.avatar_url"
                        :initials="comment.user?.initials"
                        :name="comment.user?.name"
                        size="sm"
                    />

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline gap-x-2">
                            <span class="text-sm font-medium text-ink">
                                {{ comment.user?.name }}
                            </span>

                            <span
                                v-if="comment.is_suggestion"
                                class="pill bg-brand-50 text-brand-700 ring-brand-100"
                            >
                                Suggestion
                            </span>

                            <span
                                v-if="dayLabel(comment)"
                                class="text-xs text-ink-faint"
                            >
                                {{ dayLabel(comment) }}
                            </span>
                        </div>

                        <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-ink-muted">
                            {{ comment.body }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-col gap-1">
                        <button
                            v-if="canEdit && comment.is_suggestion"
                            type="button"
                            class="btn-secondary px-2 py-1 text-xs"
                            @click="toggleResolved(comment)"
                        >
                            Done
                        </button>

                        <button
                            type="button"
                            class="btn-secondary px-2 py-1 text-xs text-danger-600"
                            @click="remove(comment)"
                        >
                            Remove
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <p
            v-else
            class="mt-5 rounded-lg bg-surface-sunken px-4 py-5 text-center text-sm text-ink-muted"
        >
            Nothing on the plan yet.
        </p>

        <!-- The notes that have been dealt with. -->
        <details
            v-if="closed.length"
            class="mt-4"
        >
            <summary class="cursor-pointer text-sm font-medium text-ink-muted">
                {{ closed.length }}
                {{ closed.length === 1 ? 'note' : 'notes' }} already dealt with
            </summary>

            <ul class="mt-3 space-y-2">
                <li
                    v-for="comment in closed"
                    :key="comment.id"
                    class="rounded-lg border border-line p-3 opacity-70"
                >
                    <p class="text-sm font-medium text-ink">
                        {{ comment.user?.name }}
                    </p>

                    <p class="mt-1 whitespace-pre-line text-sm text-ink-muted">
                        {{ comment.body }}
                    </p>

                    <button
                        v-if="canEdit"
                        type="button"
                        class="btn-secondary mt-2 px-2 py-1 text-xs"
                        @click="toggleResolved(comment)"
                    >
                        Reopen
                    </button>
                </li>
            </ul>
        </details>
    </Card>
</template>
