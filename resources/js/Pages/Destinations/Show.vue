<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import DestinationCard from '@/Components/DestinationCard.vue';
import PlaceCover from '@/Components/PlaceCover.vue';
import PromoBanner from '@/Components/PromoBanner.vue';
import RichText from '@/Components/RichText.vue';
import StarRating from '@/Components/StarRating.vue';
import StatusPill from '@/Components/StatusPill.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import SuggestionForm from '@/Pages/Destinations/Partials/SuggestionForm.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    destination: { type: Object, required: true },
    reviews: { type: Array, default: () => [] },
    my_review: { type: Object, default: null },
    interested_count: { type: Number, default: 0 },
    is_interested: { type: Boolean, default: false },
    can_edit: { type: Boolean, default: false },
    can_review: { type: Boolean, default: false },
    nearby: { type: Array, default: () => [] },
    guides: { type: Array, default: () => [] },
    stays: { type: Array, default: () => [] },
    ad: { type: Object, default: null },
});

const { t, number, date, districtName } = useLocale();

const isLoggedIn = computed(() => Boolean(usePage().props.auth?.user));
const isApproved = computed(() => props.destination.status === 'approved');

// The photo shown large. The strip under it changes it.
const photoIndex = ref(0);
const photo = computed(() => props.destination.photos[photoIndex.value]?.url ?? props.destination.cover_url);

const review = useForm({
    rating: props.my_review?.rating ?? 0,
    body: props.my_review?.body ?? '',
});

function sendReview() {
    review.post(route('destinations.reviews.store', props.destination.slug), { preserveScroll: true });
}

function toggleInterest() {
    router.post(route('destinations.interest', props.destination.slug), {}, { preserveScroll: true });
}
</script>

<template>
    <SiteLayout :title="destination.name" hide-heading>
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <article class="card overflow-hidden">
                <div class="aspect-[16/9] bg-surface-sunken">
                    <PlaceCover :url="photo" :alt="destination.name" :category="destination.category" eager />
                </div>

                <div v-if="destination.photos.length > 1" class="flex gap-2 overflow-x-auto p-2">
                    <button
                        v-for="(item, index) in destination.photos"
                        :key="item.id"
                        type="button"
                        class="h-16 w-24 shrink-0 overflow-hidden rounded-lg ring-2"
                        :class="index === photoIndex ? 'ring-brand-600' : 'ring-transparent'"
                        :aria-label="`${t('Photo')} ${number(index + 1)}`"
                        :aria-pressed="index === photoIndex"
                        @click="photoIndex = index"
                    >
                        <img :src="item.url" alt="" class="h-full w-full object-cover" loading="lazy">
                    </button>
                </div>

                <div class="p-4 sm:p-7">
                    <StatusPill v-if="! isApproved" :status="destination.status" class="mb-3" />

                    <h1 class="text-balance text-2xl font-bold leading-tight text-ink sm:text-3xl">{{ destination.name }}</h1>

                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-muted">
                        <span class="inline-flex items-center gap-1">
                            <AppIcon name="place" class="!size-4" />
                            {{ [destination.upazila, districtName(destination)].filter(Boolean).join(', ') }}
                        </span>
                        <span>{{ t(destination.category_label) }}</span>
                        <span>{{ number(destination.views) }} {{ t('views') }}</span>
                    </p>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <button
                            v-if="isApproved && isLoggedIn"
                            type="button"
                            :class="is_interested ? 'btn-primary' : 'btn-secondary'"
                            :aria-pressed="is_interested"
                            @click="toggleInterest"
                        >
                            <AppIcon name="saved" :solid="is_interested" class="!size-4" />
                            {{ t('I want to go') }}
                            <span v-if="interested_count">{{ number(interested_count) }}</span>
                        </button>

                        <a v-if="destination.map_url" :href="destination.map_url" target="_blank" rel="noopener nofollow" class="btn-secondary">
                            <AppIcon name="trips" class="!size-4" />
                            {{ t('Open in Maps') }}
                        </a>

                        <Link v-if="can_edit" :href="route('destinations.edit', destination.slug)" class="btn-secondary">
                            {{ t('Edit') }}
                        </Link>
                    </div>

                    <RichText class="mt-7 max-w-[42rem]" :text="destination.body" />

                    <div v-if="destination.youtube_id" class="mt-7 aspect-video overflow-hidden rounded-lg bg-black">
                        <iframe
                            class="h-full w-full"
                            :src="`https://www.youtube-nocookie.com/embed/${destination.youtube_id}`"
                            :title="destination.name"
                            loading="lazy"
                            allowfullscreen
                        />
                    </div>

                    <p class="mt-7 border-t border-line pt-4 text-sm text-ink-muted">
                        {{ t('Written by') }} <span class="font-medium text-ink">{{ destination.contributor_name }}</span>
                    </p>
                </div>
            </article>

            <aside class="space-y-4 lg:sticky lg:top-[4.5rem]">
                <section class="card p-4">
                    <h2 class="section-title">{{ t('Plan it from here') }}</h2>

                    <Link
                        :href="route('tours.index', { q: destination.district })"
                        class="menu-row mt-2"
                    >
                        <AppIcon name="people" class="!size-5 text-brand-600" />
                        {{ t('Trips going there') }}
                    </Link>
                    <Link :href="route('buses.index')" class="menu-row">
                        <AppIcon name="bus" class="!size-5 text-brand-600" />
                        {{ t('Find a bus') }}
                    </Link>
                    <Link :href="route('emergency.index')" class="menu-row">
                        <AppIcon name="emergency" class="!size-5 text-brand-600" />
                        {{ t('Emergency numbers') }}
                    </Link>
                </section>

                <section v-if="guides.length" class="card p-4">
                    <h2 class="section-title">{{ t('Local guides') }}</h2>
                    <Link v-for="guide in guides" :key="guide.id" :href="route('guides.show', guide.slug)" class="menu-row">
                        {{ guide.name }}
                    </Link>
                </section>

                <section v-if="stays.length" class="card p-4">
                    <h2 class="section-title">{{ t('Somewhere to stay') }}</h2>
                    <Link v-for="stay in stays" :key="stay.id" :href="route('accommodations.show', stay.slug)" class="menu-row">
                        <span class="min-w-0 truncate">{{ stay.name }}</span>
                        <span class="ml-auto shrink-0 text-xs font-normal text-ink-muted">{{ t(stay.type_label) }}</span>
                    </Link>
                </section>

                <PromoBanner :promo="ad" />
            </aside>
        </div>

        <template v-if="isApproved">
            <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <section class="card p-4 sm:p-7">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-lg font-bold text-ink">{{ t('Reviews') }}</h2>

                        <template v-if="destination.rating">
                            <StarRating :model-value="destination.rating" />
                            <span class="text-sm text-ink-muted">
                                {{ number(destination.rating) }} ({{ number(destination.reviews_count) }})
                            </span>
                        </template>
                    </div>

                    <form v-if="can_review" class="mt-4 rounded-lg bg-surface-sunken p-4" @submit.prevent="sendReview">
                        <p class="text-sm font-medium text-ink">{{ t(my_review ? 'Change your review' : 'Have you been? Rate it.') }}</p>

                        <StarRating v-model="review.rating" editable class="-ml-2 mt-1" />

                        <textarea
                            v-model="review.body"
                            rows="3"
                            maxlength="2000"
                            class="input mt-2"
                            :placeholder="t('What should the next person know?')"
                            :aria-label="t('Your review')"
                        />

                        <p v-if="review.errors.rating || review.errors.body" class="mt-1 text-xs font-medium text-danger-600">
                            {{ review.errors.rating || review.errors.body }}
                        </p>

                        <button type="submit" class="btn-primary mt-3" :disabled="review.processing || ! review.rating">
                            {{ t('Send review') }}
                        </button>
                    </form>

                    <p v-else-if="! isLoggedIn" class="mt-3 text-sm text-ink-muted">
                        <Link :href="route('login')" class="link-brand">{{ t('Log in') }}</Link>
                        {{ t('to write a review.') }}
                    </p>

                    <ul v-if="reviews.length" class="mt-5 divide-y divide-line">
                        <li v-for="item in reviews" :key="item.id" class="flex gap-3 py-4">
                            <UserAvatar
                                :url="item.author?.avatar_url"
                                :initials="item.author?.initials"
                                :name="item.author?.name"
                                size="sm"
                            />

                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">
                                    {{ item.author?.name }}
                                    <span class="ml-1 font-normal text-ink-muted">{{ date(item.created_at) }}</span>
                                </p>
                                <StarRating :model-value="item.rating" class="mt-0.5" />
                                <p v-if="item.body" class="mt-1.5 whitespace-pre-line break-words text-[15px] text-ink">{{ item.body }}</p>
                            </div>
                        </li>
                    </ul>

                    <p v-else class="mt-4 text-sm text-ink-muted">{{ t('No reviews yet.') }}</p>
                </section>

                <SuggestionForm :slug="destination.slug" :is-logged-in="isLoggedIn" />
            </div>

            <section v-if="nearby.length" class="mt-10">
                <h2 class="text-lg font-bold text-ink">{{ t('More in') }} {{ districtName(destination) }}</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <DestinationCard v-for="near in nearby" :key="near.id" :destination="near" />
                </div>
            </section>
        </template>
    </SiteLayout>
</template>
