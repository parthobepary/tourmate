<script setup>
import UserAvatar from '@/Components/UserAvatar.vue';

/**
 * The trip's common fund — the jomar khata.
 *
 * Money coming in, money going out of the pot, and what should still be
 * in it. The expenses answer "what did the trip cost"; this answers
 * "whose money is paying for it, and is any of it left".
 *
 * The three figures are deliberately shown together: collected minus
 * spent-from-fund is what should be in hand, and a group can check that
 * against the actual cash before anybody has to go looking for it.
 */
defineProps({
    fund: { type: Object, required: true },
    contributions: { type: Array, default: () => [] },
});

const emit = defineEmits(['add', 'edit', 'remove']);

/**
 * The method labels. The server sends the keys; the words live here.
 */
const methodLabels = {
    cash: 'Cash',
    bkash: 'bKash',
    nagad: 'Nagad',
    rocket: 'Rocket',
    bank: 'Bank transfer',
    other: 'Other',
};

/**
 * A date the way a person would write it, not the way a database
 * stores it.
 */
function readableDate(value) {
    if (! value) {
        return '';
    }

    return new Date(`${value}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
    });
}
</script>

<template>
    <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="section-title">The group fund</h2>

                <p class="hint mt-1">
                    Money handed in before it is spent.
                </p>
            </div>

            <button
                type="button"
                class="btn-ghost shrink-0 px-3"
                @click="emit('add')"
            >
                Add money in
            </button>
        </div>

        <!-- In, out, and what is left. -->
        <dl class="mt-4 grid grid-cols-3 gap-3 text-center">
            <div class="rounded-lg bg-surface-sunken px-2 py-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                    Collected
                </dt>

                <dd class="mt-1 text-base font-semibold text-ink">
                    {{ fund.collected_display }}
                </dd>
            </div>

            <div class="rounded-lg bg-surface-sunken px-2 py-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                    Spent from it
                </dt>

                <dd class="mt-1 text-base font-semibold text-ink">
                    {{ fund.spent_from_fund_display }}
                </dd>
            </div>

            <div
                class="rounded-lg px-2 py-3"
                :class="fund.is_overdrawn ? 'bg-danger-50' : 'bg-success-50'"
            >
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                    In hand
                </dt>

                <dd
                    class="mt-1 text-base font-semibold"
                    :class="fund.is_overdrawn ? 'text-danger-600' : 'text-success-700'"
                >
                    {{ fund.in_hand_display }}
                </dd>
            </div>
        </dl>

        <p
            v-if="fund.is_overdrawn"
            class="mt-3 rounded-lg bg-danger-50 px-3 py-2 text-xs text-danger-600"
        >
            The fund has paid out more than it ever took in. Either some
            money handed over has not been written down, or an expense is
            marked as coming from the fund when it did not.
        </p>

        <!-- The book itself. -->
        <ul
            v-if="contributions.length"
            class="mt-4 divide-y divide-line"
        >
            <li
                v-for="row in contributions"
                :key="row.id"
                class="flex items-center gap-3 py-3"
            >
                <UserAvatar
                    :url="row.contributor?.avatar_url"
                    :initials="row.contributor?.initials"
                    :name="row.contributor?.name"
                    size="sm"
                />

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-ink">
                        {{ row.contributor?.name }}
                    </p>

                    <p class="truncate text-xs text-ink-muted">
                        {{ methodLabels[row.method] ?? row.method }} ·
                        {{ readableDate(row.paid_on) }}
                        <template v-if="row.note"> · {{ row.note }}</template>
                    </p>
                </div>

                <p class="shrink-0 text-sm font-semibold text-ink">
                    {{ row.amount_display }}
                </p>

                <div class="flex shrink-0 gap-1">
                    <button
                        type="button"
                        class="rounded p-1 text-ink-faint hover:bg-surface-sunken hover:text-ink"
                        :aria-label="`Change ${row.contributor?.name}'s contribution`"
                        @click="emit('edit', row)"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        class="rounded p-1 text-ink-faint hover:bg-danger-50 hover:text-danger-600"
                        :aria-label="`Remove ${row.contributor?.name}'s contribution`"
                        @click="emit('remove', row)"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </li>
        </ul>

        <p
            v-else
            class="mt-4 rounded-lg bg-surface-sunken px-3 py-4 text-sm text-ink-muted"
        >
            Nobody has put money in yet. Record what the group collects
            and the spending can be paid out of it.
        </p>
    </div>
</template>
