<script setup>
import UserAvatar from '@/Components/UserAvatar.vue';

/**
 * Who paid what, who owes what, and the smallest set of transfers that
 * would settle it.
 *
 * The balances are computed over every expense on the trip, not over
 * the page that happens to be on screen — a filter is a view, not a
 * different trip.
 */
defineProps({
    balances: { type: Array, default: () => [] },
    settlements: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="space-y-6">
        <!-- Each person's balance. -->
        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">Balances</h2>

            <ul class="mt-4 divide-y divide-line">
                <li
                    v-for="entry in balances"
                    :key="entry.user.id"
                    class="flex items-center gap-3 py-3"
                >
                    <UserAvatar
                        :url="entry.user.avatar_url"
                        :initials="entry.user.initials"
                        :name="entry.user.name"
                        size="sm"
                    />

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink">
                            {{ entry.user.name }}
                        </p>

                        <p class="text-xs text-ink-muted">
                            put in {{ entry.paid_display }} ·
                            share {{ entry.share_display }}
                        </p>

                        <!-- Where their money went in, when both routes
                             were used. One number on its own says nothing
                             the line above has not already said. -->
                        <p
                            v-if="entry.contributed > 0 && entry.pocket > 0"
                            class="text-xs text-ink-faint"
                        >
                            {{ entry.pocket_display }} paid directly,
                            {{ entry.contributed_display }} into the fund
                        </p>
                    </div>

                    <div class="shrink-0 text-right">
                        <p
                            class="text-sm font-semibold"
                            :class="{
                                'text-success-700': entry.status === 'owed',
                                'text-danger-600': entry.status === 'owes',
                                'text-ink-muted': entry.status === 'settled',
                            }"
                        >
                            {{ entry.net_display }}
                        </p>

                        <p class="text-xs text-ink-faint">
                            <template v-if="entry.status === 'owed'">is owed</template>
                            <template v-else-if="entry.status === 'owes'">owes</template>
                            <template v-else>settled up</template>
                        </p>
                    </div>
                </li>
            </ul>
        </div>

        <!-- The transfers that would settle it. -->
        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">Settling up</h2>

            <p class="hint mt-1">
                This is a suggestion, not a payment. Nothing here moves
                money — it just says who should pay whom.
            </p>

            <ul
                v-if="settlements.length"
                class="mt-4 space-y-2"
            >
                <li
                    v-for="(settlement, index) in settlements"
                    :key="index"
                    class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-line bg-surface-sunken/50 px-3 py-2.5"
                >
                    <span class="min-w-0 flex-1 text-sm font-medium text-ink">
                        {{ settlement.from?.name }}
                    </span>

                    <svg class="size-4 shrink-0 text-ink-faint" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>

                    <span class="min-w-0 flex-1 text-sm font-medium text-ink">
                        {{ settlement.to?.name }}
                    </span>

                    <span class="shrink-0 text-sm font-semibold text-brand-700">
                        {{ settlement.amount_display }}
                    </span>
                </li>
            </ul>

            <p
                v-else
                class="mt-4 rounded-lg bg-surface-sunken px-3 py-4 text-sm text-ink-muted"
            >
                Nobody owes anybody. The trip is settled up.
            </p>
        </div>
    </div>
</template>
