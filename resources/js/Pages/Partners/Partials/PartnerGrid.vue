<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    travellers: {
        type: Object,
        required: true,
    },
});

/**
 * A traveller's budget, as a band.
 *
 * The exact figure is not published — only the floor and the ceiling, so
 * somebody can see whether the two of them are roughly in the same place
 * without either of them putting a number on a profile.
 */
function budgetBand(traveller) {
    const min = traveller.budget_min;
    const max = traveller.budget_max;

    if (min !== null && min !== undefined && max !== null && max !== undefined) {
        return `${formatAmount(min)} – ${formatAmount(max)}`;
    }

    if (min !== null && min !== undefined) {
        return `From ${formatAmount(min)}`;
    }

    if (max !== null && max !== undefined) {
        return `Up to ${formatAmount(max)}`;
    }

    return null;
}

/**
 * The amount, in taka.
 *
 * The budget is stored in minor units — paisa — so it is divided out
 * before it is shown.
 */
function formatAmount(value) {
    const major = Number(value) / 100;

    return `৳${major.toLocaleString(undefined, {
        maximumFractionDigits: 0,
    })}`;
}
</script>

<template>
    <div class="space-y-6">
        <p v-if="travellers.total > 0" class="text-sm text-ink-muted">
            {{ travellers.total }}
            {{ travellers.total === 1 ? 'traveller' : 'travellers' }} to go with.
        </p>

        <div
            v-if="travellers.data.length === 0"
            class="rounded-card border border-line bg-surface-card"
        >
            <EmptyState
                title="Nobody matches those filters"
                description="Try widening the search — a different city, a different pace, or a different budget."
            >
                <Link
                    :href="route('tours.index')"
                    class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                >
                    Browse the open trips instead
                </Link>
            </EmptyState>
        </div>

        <div
            v-else
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="traveller in travellers.data"
                :key="traveller.id"
                class="flex flex-col rounded-card border border-line bg-surface-card p-5 shadow-card transition-shadow hover:shadow-raised"
            >
                <div class="flex items-start gap-3">
                    <UserAvatar
                        :url="traveller.avatar_url"
                        :initials="traveller.initials"
                        :name="traveller.name"
                        size="lg"
                    />

                    <div class="min-w-0 flex-1">
                        <h3 class="truncate font-semibold text-ink">
                            <!-- The name is the link to the profile, so it
                                 needs a tap target a thumb can hit. -->
                            <Link
                                :href="route('profile.show', traveller.id)"
                                class="inline-flex min-h-[2rem] items-center hover:text-brand-800 hover:underline"
                            >
                                {{ traveller.name }}
                            </Link>
                        </h3>

                        <p
                            v-if="traveller.city"
                            class="truncate text-sm text-ink-muted"
                        >
                            {{ traveller.city }}
                        </p>
                    </div>
                </div>

                <p
                    v-if="traveller.bio"
                    class="mt-3 line-clamp-3 text-sm text-ink-muted"
                >
                    {{ traveller.bio }}
                </p>

                <!-- The preferences. Each one is a choice about how the
                     person likes to travel — nothing protected is
                     matched on or shown here. -->
                <dl
                    class="mt-4 space-y-2 text-sm text-ink-muted"
                >
                    <div
                        v-if="traveller.travel_style_label"
                        class="flex gap-2"
                    >
                        <dt class="w-20 shrink-0 text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Style
                        </dt>
                        <dd>{{ traveller.travel_style_label }}</dd>
                    </div>

                    <div v-if="traveller.pace_label" class="flex gap-2">
                        <dt class="w-20 shrink-0 text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Pace
                        </dt>
                        <dd>{{ traveller.pace_label }}</dd>
                    </div>

                    <div
                        v-if="budgetBand(traveller)"
                        class="flex gap-2"
                    >
                        <dt class="w-20 shrink-0 text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Budget
                        </dt>
                        <dd>{{ budgetBand(traveller) }}</dd>
                    </div>
                </dl>

                <ul
                    v-if="traveller.interests && traveller.interests.length"
                    class="mt-4 flex flex-wrap gap-1.5"
                >
                    <li
                        v-for="interest in traveller.interests"
                        :key="interest"
                        class="inline-flex rounded-full bg-surface-sunken px-2.5 py-1 text-xs font-medium text-ink-muted"
                    >
                        {{ interest }}
                    </li>
                </ul>

                <div class="mt-5 border-t border-line pt-4">
                    <Link
                        :href="route('profile.show', traveller.id)"
                        class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                    >
                        View profile
                    </Link>
                </div>
            </article>
        </div>

        <PaginationLinks :paginator="travellers" noun="travellers" />
    </div>
</template>
