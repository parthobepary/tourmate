<script setup>
/**
 * What the trip has spent, and which headings it went on.
 *
 * The figures are computed over every expense on the trip, not over the
 * page the list happens to be showing — a filter is a view of the money,
 * not a different set of it.
 *
 * Only headings with spending on them are sent, biggest first, so the
 * list reads as "where the money went" rather than as a form with most
 * of its boxes empty.
 */
const props = defineProps({
    total: { type: String, default: '0' },
    currency: { type: String, required: true },
    spending: { type: Array, default: () => [] },
    categoryLabels: { type: Object, default: () => ({}) },
});

/**
 * The widest heading sets the full bar, so the second-largest heading is
 * read against the largest rather than against the whole trip. Scaling
 * every bar to 100% of the total would leave them all as slivers on a
 * trip whose costs are spread evenly.
 */
const widest = () => Math.max(...props.spending.map((row) => row.total), 0);

const barWidth = (row) => {
    const top = widest();

    return top > 0 ? `${Math.max((row.total / top) * 100, 2)}%` : '0%';
};
</script>

<template>
    <div class="space-y-6">
        <!-- What the trip has spent so far. -->
        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                Spent so far
            </p>

            <p class="mt-1 text-3xl font-bold tracking-tight text-ink">
                {{ total }}
                <span class="text-base font-semibold text-ink-muted">{{ currency }}</span>
            </p>
        </div>

        <!-- Which heading the money went on. -->
        <div class="rounded-card border border-line bg-surface-card p-5 shadow-card">
            <h2 class="section-title">Where it went</h2>

            <ul
                v-if="spending.length"
                class="mt-4 space-y-3"
            >
                <li
                    v-for="row in spending"
                    :key="row.category"
                >
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="truncate text-sm font-medium text-ink">
                            {{ categoryLabels[row.category] ?? row.category }}
                        </p>

                        <p class="shrink-0 text-sm font-semibold text-ink">
                            {{ row.total_display }}
                        </p>
                    </div>

                    <div class="mt-1.5 flex items-center gap-3">
                        <div
                            class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-sunken"
                            role="presentation"
                        >
                            <div
                                class="h-full rounded-full bg-brand-500"
                                :style="{ width: barWidth(row) }"
                            />
                        </div>

                        <p class="shrink-0 text-xs tabular-nums text-ink-faint">
                            {{ row.percent }}% ·
                            {{ row.count }}{{ row.count === 1 ? ' expense' : ' expenses' }}
                        </p>
                    </div>
                </li>
            </ul>

            <p
                v-else
                class="mt-4 rounded-lg bg-surface-sunken px-3 py-4 text-sm text-ink-muted"
            >
                Nothing has been spent yet. Add the first expense and it
                will show up here.
            </p>
        </div>
    </div>
</template>
