<script setup>
import Card from '@/Components/Card.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * The questions put to the group.
 *
 * A planner asks the question; everybody on the trip answers it. The
 * tally is shown to everyone, but the names behind it only when the
 * poll was not asked anonymously.
 */
const props = defineProps({
    polls: { type: Array, default: () => [] },
    tourSlug: { type: String, required: true },
    // Whether the reader may answer.
    canParticipate: { type: Boolean, default: false },
    // Whether the reader may ask and close.
    canEdit: { type: Boolean, default: false },
    // The person reading the page.
    currentUserId: { type: Number, default: null },
});

const busy = ref(null);
const error = ref(null);

// The list lives here as well as on the page, because answering a poll
// is a plain request rather than an Inertia visit — the answer comes
// back as JSON and is written into this copy.
const polls = ref([...props.polls]);

// Which options the reader has voted for.
//
// The broadcast that carries a vote goes to everybody on the trip at
// once, so it cannot say who voted for what. The reader's own votes
// are kept here and laid over whatever arrives, so somebody else's vote
// never clears the mark on the reader's own answer.
const myVotes = ref({});

function rememberMyVotes(list) {
    for (const poll of list ?? []) {
        if (Array.isArray(poll.my_option_ids)) {
            myVotes.value = { ...myVotes.value, [poll.id]: [...poll.my_option_ids] };
        }
    }
}

/**
 * The list as the reader sees it — the incoming shape with the
 * reader's own votes laid over it.
 */
function withMyVotes(list) {
    return (list ?? []).map((poll) => {
        const own = myVotes.value[poll.id];

        if (! own) {
            return poll;
        }

        return { ...poll, my_option_ids: own };
    });
}

rememberMyVotes(polls.value);

watch(
    () => props.polls,
    (next) => {
        rememberMyVotes(next);
        polls.value = withMyVotes(next);
    },
);

const openPolls = computed(() => polls.value.filter((poll) => poll.is_open));

/**
 * How many votes an option has, as a share of the people who took part.
 *
 * A multiple-choice poll can give every option more than half, so the
 * bar is capped rather than allowed to overflow.
 */
function share(poll, option) {
    if (! poll.participant_count) {
        return 0;
    }

    return Math.min(100, Math.round((option.vote_count / poll.participant_count) * 100));
}

function isMine(poll, option) {
    return (poll.my_option_ids ?? []).includes(option.id);
}

/**
 * Answer the poll.
 *
 * The request is a plain fetch rather than an Inertia visit. The answer
 * comes back as JSON — the poll as it now stands, with the reader's own
 * vote in it — and is written into the list. The broadcast goes to the
 * others in the trip, not back to the person who voted, so without this
 * the reader's own tap would leave the row unchanged.
 */
async function vote(poll, option) {
    if (! props.canParticipate || busy.value !== null) {
        return;
    }

    if (! poll.is_open) {
        return;
    }

    busy.value = `${poll.id}:${option.id}`;
    error.value = null;

    try {
        const response = await fetch(
            route('tours.polls.vote', [props.tourSlug, poll.id]),
            {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ option_id: option.id }),
            },
        );

        const body = await response.json().catch(() => ({}));

        if (! response.ok) {
            error.value = body?.message ?? 'That vote did not go through.';

            return;
        }

        if (body?.poll) {
            // The answer carries the reader's own votes, so they are
            // remembered before the list is written.
            rememberMyVotes([body.poll]);

            polls.value = polls.value.map((entry) =>
                entry.id === body.poll.id ? body.poll : entry,
            );
        }
    } catch {
        error.value = 'That vote did not go through. Check your connection and try again.';
    } finally {
        busy.value = null;
    }
}

function closePoll(poll, optionId) {
    router.patch(
        route('tours.polls.close', [props.tourSlug, poll.id]),
        { decided_option_id: optionId ?? null },
        { preserveScroll: true },
    );
}

/**
 * Close the poll and record the answer the group agreed on.
 */
function decide(poll, option) {
    closePoll(poll, option.id);
}

function removePoll(poll) {
    // `router.delete` takes the options as its second argument, so
    // they are passed here rather than after a second `{}`.
    router.delete(route('tours.polls.destroy', [props.tourSlug, poll.id]), {
        preserveScroll: true,
    });
}

function categoryLabel(category) {
    const labels = {
        general: 'General',
        destination: 'Destination',
        dates: 'Dates',
        transport: 'Transport',
        accommodation: 'Stay',
        activities: 'Activities',
    };

    return labels[category] ?? 'General';
}

function deadline(poll) {
    if (! poll.closes_at) {
        return null;
    }

    return new Date(poll.closes_at).toLocaleString(undefined, {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <Card v-if="polls.length">
        <div class="flex items-center justify-between gap-3">
            <h2 class="section-title">Decisions</h2>

            <span class="text-xs font-medium text-ink-muted">
                {{ openPolls.length }} open
            </span>
        </div>

        <ul class="mt-4 space-y-4">
            <li
                v-for="poll in polls"
                :key="poll.id"
                class="rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-ink">
                            {{ poll.question }}
                        </p>

                        <p class="mt-0.5 text-xs text-ink-faint">
                            {{ categoryLabel(poll.category) }}
                            · asked by {{ poll.creator?.name ?? 'the planner' }}
                            <template v-if="poll.type === 'multiple'">
                                · pick as many as you like
                            </template>
                            <template v-else>
                                · pick one
                            </template>
                        </p>
                    </div>

                    <span
                        class="shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold uppercase tracking-wide"
                        :class="poll.is_open
                            ? 'bg-brand-50 text-brand-700'
                            : 'bg-surface-card text-ink-muted ring-1 ring-inset ring-line'"
                    >
                        {{ poll.is_open ? 'Open' : 'Closed' }}
                    </span>
                </div>

                <!-- The deadline, when the poll was given one. -->
                <p
                    v-if="poll.closes_at && poll.is_open"
                    class="mt-1.5 text-xs text-ink-faint"
                >
                    Closes {{ deadline(poll) }}
                </p>

                <ul class="mt-3 space-y-2">
                    <li
                        v-for="option in poll.options"
                        :key="option.id"
                        class="rounded-lg border px-3 py-2.5 transition-colors"
                        :class="isMine(poll, option)
                            ? 'border-brand-300 bg-brand-50'
                            : 'border-line bg-surface-card'"
                    >
                        <!-- The answer and its tally. A button, because
                             tapping it is how a person votes. -->
                        <button
                            type="button"
                            class="w-full text-left"
                            :class="! poll.is_open || ! canParticipate
                                ? 'cursor-default opacity-80'
                                : 'cursor-pointer'"
                            :disabled="! canParticipate || ! poll.is_open || busy !== null"
                            :aria-pressed="isMine(poll, option)"
                            @click="vote(poll, option)"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <span
                                    class="min-w-0 text-sm font-medium"
                                    :class="isMine(poll, option) ? 'text-brand-800' : 'text-ink'"
                                >
                                    {{ option.label }}
                                </span>

                                <span class="shrink-0 text-xs font-semibold text-ink-muted">
                                    {{ option.vote_count }}
                                </span>
                            </div>

                            <p
                                v-if="option.note"
                                class="mt-0.5 text-xs text-ink-muted"
                            >
                                {{ option.note }}
                            </p>

                            <!-- How much of the group picked this. -->
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-sunken">
                                <div
                                    class="h-full rounded-full transition-all"
                                    :class="isMine(poll, option) ? 'bg-brand-600' : 'bg-ink-faint/40'"
                                    :style="{ width: `${share(poll, option)}%` }"
                                ></div>
                            </div>
                        </button>

                        <!-- The answer the group settled on. -->
                        <p
                            v-if="poll.decided_option_id === option.id"
                            class="mt-2 text-xs font-semibold text-success-700"
                        >
                            This is the answer
                        </p>

                        <!-- A planner records the decision by picking the
                             answer. This is a sibling of the vote
                             button, not a child — a button inside a
                             button is not valid, and the browser will
                             not click it. -->
                        <button
                            v-else-if="canEdit && ! poll.is_open"
                            type="button"
                            class="mt-2 inline-flex min-h-[2rem] items-center rounded-lg border border-line bg-surface-card px-2.5 text-xs font-semibold text-ink transition-colors hover:bg-surface-sunken"
                            @click="decide(poll, option)"
                        >
                            This is the answer
                        </button>

                        <!-- Who picked it. An anonymous poll never shows
                             this, so nothing is sent to show. -->
                        <div
                            v-if="! poll.is_anonymous && option.voters.length"
                            class="mt-2 flex flex-wrap items-center gap-1.5"
                        >
                            <UserAvatar
                                v-for="voter in option.voters"
                                :key="voter.id"
                                :url="voter.avatar_url"
                                :initials="voter.initials"
                                :name="voter.name"
                                size="sm"
                                :title="voter.name"
                            />
                        </div>
                    </li>
                </ul>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs text-ink-faint">
                        {{ poll.participant_count }}
                        {{ poll.participant_count === 1 ? 'person has' : 'people have' }}
                        answered
                        <template v-if="poll.is_anonymous">
                            · anonymous
                        </template>
                    </p>

                    <div
                        v-if="canEdit"
                        class="flex items-center gap-2"
                    >
                        <!-- An open poll is closed by hand; a closed one
                             can be reopened. -->
                        <button
                            v-if="poll.is_open"
                            type="button"
                            class="inline-flex min-h-[2rem] items-center rounded-lg border border-line bg-surface-card px-2.5 text-xs font-semibold text-ink transition-colors hover:bg-surface-sunken"
                            @click="closePoll(poll, null)"
                        >
                            Close
                        </button>

                        <button
                            v-else
                            type="button"
                            class="inline-flex min-h-[2rem] items-center rounded-lg border border-line bg-surface-card px-2.5 text-xs font-semibold text-ink transition-colors hover:bg-surface-sunken"
                            @click="closePoll(poll, null)"
                        >
                            Reopen
                        </button>

                        <button
                            type="button"
                            class="inline-flex min-h-[2rem] items-center px-2.5 text-xs font-semibold text-danger-600 underline-offset-2 hover:text-danger-700 hover:underline"
                            @click="removePoll(poll)"
                        >
                            Remove
                        </button>
                    </div>
                </div>

                <!-- The decision the group reached. -->
                <p
                    v-if="poll.decided_option_id"
                    class="mt-2 rounded-lg bg-success-50 px-3 py-2 text-xs font-medium text-success-700"
                >
                    The group chose
                    {{
                        poll.options.find((option) => option.id === poll.decided_option_id)?.label
                    }}
                </p>
            </li>
        </ul>

        <p
            v-if="! canParticipate"
            class="mt-3 text-xs text-ink-faint"
        >
            Join the trip to answer the questions.
        </p>

        <p
            v-if="error"
            class="mt-3 text-xs font-medium text-danger-600"
            role="alert"
        >
            {{ error }}
        </p>
    </Card>
</template>
