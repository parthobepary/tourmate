<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import HomeCommunity from '@/Components/HomeCommunity.vue';
import PublicNav from '@/Components/PublicNav.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import TourPlanCard from '@/Pages/TourPlans/Partials/TourPlanCard.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    trips: {
        type: Array,
        default: () => [],
    },
    isLoggedIn: {
        type: Boolean,
        default: false,
    },
    featured: { type: Array, default: () => [] },
    popular: { type: Array, default: () => [] },
    blogPosts: { type: Array, default: () => [] },
    ad: { type: Object, default: null },
});

const hasTrips = computed(() => props.trips.length > 0);
</script>

<template>
    <Head title="Pothik — find people to travel with" />

    <div class="min-h-screen bg-surface-page">
        <PublicNav />

        <main>
            <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
                <div class="max-w-2xl">
                    <span
                        class="pill bg-brand-50 text-brand-800 ring-brand-100"
                    >
                        Traveller-led trips
                    </span>

                    <h1
                        class="mt-5 text-4xl font-bold leading-tight tracking-tight text-ink sm:text-5xl"
                    >
                        Find people to travel with.
                    </h1>

                    <p class="mt-5 text-lg text-ink-muted">
                        Post the trip you are planning, let travellers apply,
                        and go together. No tour operator, no fixed group —
                        just people who want the same weekend.
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link :href="route('tours.index')" class="btn-primary">
                            Browse trips
                        </Link>

                        <Link :href="route('register')" class="btn-secondary">
                            Post your own trip
                        </Link>

                        <!-- The bus catalogue is public, and the nav
                             hides it on a phone, so it is offered here
                             too. -->
                        <Link
                            :href="route('buses.index')"
                            class="inline-flex min-h-[2.5rem] items-center px-3 text-sm font-medium text-brand-700 hover:text-brand-800 sm:hidden"
                        >
                            Find a bus
                        </Link>

                        <!-- The pricing page is public too, so somebody
                             can see what the plans are before they make
                             an account. -->
                        <Link
                            v-if="$page.props.subscriptionsEnabled"
                            :href="route('pricing.index')"
                            class="inline-flex min-h-[2.5rem] items-center px-3 text-sm font-medium text-brand-700 hover:text-brand-800"
                        >
                            See the plans
                        </Link>
                    </div>
                </div>
            </section>

            <section class="border-t border-line bg-surface-card">
                <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 class="section-title text-xl">
                                Newest open trips
                            </h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                Recently posted and still taking travellers.
                            </p>
                        </div>

                        <Link
                            :href="route('tours.index')"
                            class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                        >
                            See all trips
                        </Link>
                    </div>

                    <div
                        v-if="hasTrips"
                        class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <TourPlanCard
                            v-for="trip in trips"
                            :key="trip.id"
                            :trip="trip"
                        />
                    </div>

                    <EmptyState
                        v-else
                        class="mt-6"
                        title="No open trips yet"
                        description="Be the first to post one."
                    >
                        <Link
                            :href="route('tours.create')"
                            class="btn-primary"
                        >
                            Post a trip
                        </Link>
                    </EmptyState>
                </div>
            </section>

            <HomeCommunity
                :featured="featured"
                :popular="popular"
                :blog-posts="blogPosts"
                :promo="ad"
            />
        </main>

        <SiteFooter />
    </div>
</template>
