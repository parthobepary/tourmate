<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import PlaceCover from '@/Components/PlaceCover.vue';
import StatusPill from '@/Components/StatusPill.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    destinations: { type: Array, default: () => [] },
});

const { t, number, date, districtName } = useLocale();

// The one that is about to be removed, while the question is open.
const removing = ref(null);
const busy = ref(false);

function remove() {
    busy.value = true;

    router.delete(route('destinations.destroy', removing.value.slug), {
        preserveScroll: true,
        onFinish: () => {
            busy.value = false;
            removing.value = null;
        },
    });
}
</script>

<template>
    <SiteLayout :title="t('My places')" :description="t('The places you have written about.')">
        <template #actions>
            <Link :href="route('destinations.create')" class="btn-primary">{{ t('Add a place') }}</Link>
        </template>

        <ul v-if="destinations.length" class="space-y-3">
            <li v-for="destination in destinations" :key="destination.id" class="card flex flex-wrap items-center gap-4 p-3 sm:p-4">
                <Link :href="route('destinations.show', destination.slug)" class="block h-20 w-28 shrink-0 overflow-hidden rounded-lg">
                    <PlaceCover :url="destination.cover_url" :alt="destination.name" :category="destination.category" />
                </Link>

                <div class="min-w-0 flex-1 basis-48">
                    <Link :href="route('destinations.show', destination.slug)" class="font-semibold text-ink hover:text-brand-700">
                        {{ destination.name }}
                    </Link>

                    <p class="mt-0.5 text-sm text-ink-muted">
                        {{ districtName(destination) }}, {{ date(destination.created_at) }}, {{ number(destination.views) }} {{ t('views') }}
                    </p>

                    <p v-if="destination.review_note" class="mt-1 text-sm text-danger-700">{{ destination.review_note }}</p>
                </div>

                <StatusPill :status="destination.status" />

                <div class="flex gap-2">
                    <Link :href="route('destinations.edit', destination.slug)" class="btn-secondary">{{ t('Edit') }}</Link>
                    <button type="button" class="btn-ghost !text-danger-700" @click="removing = destination">{{ t('Remove') }}</button>
                </div>
            </li>
        </ul>

        <EmptyState
            v-else
            :title="t('You have not added a place yet')"
            :description="t('Start with somewhere near home. That is the page nobody else can write.')"
        >
            <Link :href="route('destinations.create')" class="btn-primary">{{ t('Add a place') }}</Link>
        </EmptyState>

        <Modal :show="removing !== null" max-width="md" @close="removing = null">
            <div class="p-6">
                <h2 class="text-lg font-bold text-ink">{{ t('Remove this place?') }}</h2>
                <p class="mt-1 text-sm text-ink-muted">{{ t('The page, its photos and its reviews go for good.') }}</p>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="removing = null">{{ t('Keep it') }}</button>
                    <DangerButton :disabled="busy" @click="remove">{{ t('Remove') }}</DangerButton>
                </div>
            </div>
        </Modal>
    </SiteLayout>
</template>
