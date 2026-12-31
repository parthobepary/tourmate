<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import DestinationCard from '@/Components/DestinationCard.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import PromoBanner from '@/Components/PromoBanner.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const props = defineProps({
    destinations: { type: Object, required: true },
    filters: { type: Object, required: true },
    categories: { type: Object, required: true },
    districts: { type: Array, required: true },
    ad: { type: Object, default: null },
});

const { t, districtName } = useLocale();

const form = reactive({ ...props.filters });

const isFiltered = computed(() => Boolean(props.filters.q || props.filters.district || props.filters.category));

function apply(changes = {}) {
    Object.assign(form, changes);

    router.get(
        route('destinations.index'),
        {
            q: form.q || undefined,
            district: form.district || undefined,
            category: form.category || undefined,
            sort: form.sort === 'newest' ? undefined : form.sort,
        },
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <SiteLayout
        :title="t('Destinations')"
        :description="t('Places across Bangladesh, written up by the people who went.')"
    >
        <template #actions>
            <Link :href="route('destinations.create')" class="btn-primary">
                <AppIcon name="plus" class="!size-4" />
                {{ t('Add a place') }}
            </Link>
        </template>

        <form class="card grid gap-3 p-3 sm:grid-cols-[1fr_12rem_11rem_auto] sm:p-4" role="search" @submit.prevent="apply()">
            <input
                v-model="form.q"
                type="search"
                class="input"
                :placeholder="t('Search a place or a district')"
                :aria-label="t('Search a place or a district')"
            >

            <select v-model="form.district" class="input" :aria-label="t('District')" @change="apply()">
                <option value="">{{ t('Every district') }}</option>
                <option v-for="district in districts" :key="district.name" :value="district.name">
                    {{ districtName(district) }}
                </option>
            </select>

            <select v-model="form.sort" class="input" :aria-label="t('Order')" @change="apply()">
                <option value="newest">{{ t('Newest first') }}</option>
                <option value="popular">{{ t('Most visited') }}</option>
                <option value="rating">{{ t('Best rated') }}</option>
            </select>

            <button type="submit" class="btn-primary">{{ t('Search') }}</button>
        </form>

        <div class="scroll-hidden -mx-3 mt-4 flex gap-2 overflow-x-auto px-3 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
            <button
                v-for="[key, label] in [['', 'All'], ...Object.entries(categories)]"
                :key="key"
                type="button"
                class="min-h-[2.5rem] shrink-0 rounded-full px-4 text-sm font-semibold transition-colors"
                :class="form.category === key ? 'bg-brand-600 text-white' : 'bg-surface-card text-ink shadow-card hover:bg-brand-50'"
                :aria-pressed="form.category === key"
                @click="apply({ category: key })"
            >
                {{ t(label) }}
            </button>
        </div>

        <div v-if="destinations.data.length" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <DestinationCard
                v-for="destination in destinations.data"
                :key="destination.id"
                :destination="destination"
            />
        </div>

        <EmptyState
            v-else
            class="mt-5"
            :title="t(isFiltered ? 'Nothing matches that' : 'No places yet')"
            :description="t(isFiltered ? 'Try another district or category, or add the place yourself.' : 'Be the first to write about somewhere you know.')"
        >
            <Link :href="route('destinations.create')" class="btn-primary">{{ t('Add a place') }}</Link>
        </EmptyState>

        <PaginationLinks class="mt-6" :paginator="destinations" noun="places" />

        <PromoBanner class="mt-8" :promo="ad" />
    </SiteLayout>
</template>
