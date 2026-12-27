<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The reviews of guides, for a moderator.
 *
 * A review only exists for a **completed** request, so every review
 * here is already tied to a job that was actually done. What a
 * moderator does is hide or restore it.
 */
defineProps({
    reviews: {
        type: Object,
        required: true,
    },
});

const busy = ref(false);

function toggle(review) {
    if (busy.value) {
        return;
    }

    busy.value = true;

    router.patch(
        route('moderation.guide-reviews.update', review.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => { busy.value = false; },
        },
    );
}
</script>

<template>
    <Head title="Guide reviews" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Guide reviews"
                description="Every review here belongs to a request that was completed."
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-4 page-gutter">
                <ModerationNav />

                <p
                    v-if="reviews.data.length === 0"
                    class="rounded-card border border-line bg-surface-card p-8 text-center text-sm text-ink-muted"
                >
                    No reviews yet.
                </p>

                <Card v-for="review in reviews.data" :key="review.id">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">
                                {{ review.author?.name ?? 'A traveller' }}
                                rated {{ review.guide_name ?? 'a guide' }}
                            </p>

                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ review.rating }} / 5
                                · {{ new Date(review.created_at).toLocaleString() }}
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                            :class="review.is_approved
                                ? 'bg-success-50 text-success-700 ring-success-100'
                                : 'bg-surface-sunken text-ink-faint ring-line'"
                        >
                            {{ review.is_approved ? 'Showing' : 'Hidden' }}
                        </span>
                    </div>

                    <p
                        v-if="review.body"
                        class="mt-4 whitespace-pre-line text-sm text-ink-muted"
                    >
                        {{ review.body }}
                    </p>

                    <div class="mt-4 border-t border-line pt-4">
                        <button
                            type="button"
                            class="btn-secondary"
                            :disabled="busy"
                            @click="toggle(review)"
                        >
                            {{ review.is_approved ? 'Hide it' : 'Show it again' }}
                        </button>
                    </div>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
