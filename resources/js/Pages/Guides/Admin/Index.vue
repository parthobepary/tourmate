<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The queue of guide listings, for a moderator.
 *
 * **What a moderator decides here.** They approve the **listing** —
 * the guide's own description of their own work. They do not check
 * the person: the app runs no background checks and verifies no
 * identity, so there is nothing to check. The page says so, so a
 * moderator is not misled into thinking they have done more than they
 * have.
 */
defineProps({
    guides: {
        type: Object,
        required: true,
    },
    status: {
        type: String,
        default: 'pending',
    },
});

const busy = ref(false);

function showStatus(status) {
    router.get(
        route('moderation.guides.index'),
        { status },
        { preserveScroll: true, preserveState: true },
    );
}

function approve(guide) {
    if (busy.value) {
        return;
    }

    busy.value = true;

    router.post(
        route('moderation.guides.approve', guide.slug),
        {},
        {
            preserveScroll: true,
            onFinish: () => { busy.value = false; },
        },
    );
}

function unapprove(guide) {
    if (busy.value) {
        return;
    }

    busy.value = true;

    router.post(
        route('moderation.guides.unapprove', guide.slug),
        {},
        {
            preserveScroll: true,
            onFinish: () => { busy.value = false; },
        },
    );
}
</script>

<template>
    <Head title="Guide listings" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Guide listings"
                description="Approve the listings. This approves what the guide says about themselves — not the person."
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-4 page-gutter">
                <ModerationNav />

                <!-- The piles. -->
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="option in ['pending', 'approved', 'all']"
                        :key="option"
                        type="button"
                        class="inline-flex min-h-[2.5rem] items-center rounded-lg px-3 text-sm font-medium capitalize transition-colors"
                        :class="status === option
                            ? 'bg-brand-600 text-white'
                            : 'bg-surface-card text-ink-muted ring-line hover:bg-surface-sunken hover:text-ink'"
                        :aria-pressed="status === option"
                        @click="showStatus(option)"
                    >
                        {{ option }}
                    </button>
                </div>

                <!-- The reminder of what approval means. -->
                <p class="rounded-lg border border-line bg-surface-sunken p-4 text-xs text-ink-muted">
                    The app does not run background checks and does not
                    verify identity. Approving a listing means the guide's
                    own words may be shown to travellers — it does not mean
                    the person has been vetted, and the page never says so.
                </p>

                <p
                    v-if="guides.data.length === 0"
                    class="rounded-card border border-line bg-surface-card p-8 text-center text-sm text-ink-muted"
                >
                    <template v-if="status === 'pending'">
                        Nothing is waiting for a decision.
                    </template>

                    <template v-else>
                        Nothing here.
                    </template>
                </p>

                <Card v-for="guide in guides.data" :key="guide.id">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <Link
                                :href="route('guides.show', guide.slug)"
                                class="text-sm font-semibold text-ink hover:underline"
                            >
                                {{ guide.name }}
                            </Link>

                            <p class="mt-0.5 text-xs text-ink-muted">
                                <template v-if="guide.languages?.length">
                                    {{ guide.languages.join(', ') }}
                                </template>

                                <template v-if="guide.years_experience">
                                    · {{ guide.years_experience }} years
                                </template>
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                            :class="guide.is_approved
                                ? 'bg-success-50 text-success-700 ring-success-100'
                                : 'bg-surface-sunken text-ink-muted ring-line'"
                        >
                            {{ guide.is_approved ? 'Listed' : 'Waiting' }}
                        </span>
                    </div>

                    <p
                        v-if="guide.bio"
                        class="mt-4 whitespace-pre-line text-sm text-ink-muted"
                    >
                        {{ guide.bio }}
                    </p>

                    <!-- The rate. A moderator can check it, and a
                         checked rate is what makes it visible. -->
                    <div class="mt-4 rounded-lg border border-line bg-surface-sunken p-3">
                        <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                            Rate
                        </p>

                        <p class="mt-1 text-sm text-ink">
                            <template v-if="guide.rate_min !== null && guide.rate_max !== null">
                                {{ guide.rate_min }} – {{ guide.rate_max }}
                            </template>

                            <template v-else>
                                No rate given
                            </template>
                        </p>

                        <p class="mt-1 text-xs text-ink-faint">
                            <template v-if="guide.rate_verified">
                                Checked
                                <template v-if="guide.rate_verified_at">
                                    on {{ guide.rate_verified_at }}
                                </template>
                                — travellers can see it.
                            </template>

                            <template v-else>
                                Not checked — travellers cannot see it.
                            </template>
                        </p>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                        <button
                            v-if="! guide.is_approved"
                            type="button"
                            class="btn-primary"
                            :disabled="busy"
                            @click="approve(guide)"
                        >
                            Approve the listing
                        </button>

                        <button
                            v-else
                            type="button"
                            class="btn-secondary"
                            :disabled="busy"
                            @click="unapprove(guide)"
                        >
                            Take it off the site
                        </button>

                        <Link
                            :href="route('moderation.guides.index')"
                            class="btn-ghost"
                        >
                            Open the page
                        </Link>
                    </div>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
