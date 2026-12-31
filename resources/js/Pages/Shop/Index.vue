<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import ProductPhoto from '@/Pages/Shop/Partials/ProductPhoto.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link } from '@inertiajs/vue3';

defineProps({
    products: { type: Object, required: true },
});

const { t, money } = useLocale();
</script>

<template>
    <SiteLayout :title="t('Shop')" :description="t('Things worth having in your bag. Pay when they arrive.')">
        <template v-if="$page.props.auth?.user" #actions>
            <Link :href="route('shop.orders')" class="btn-secondary">{{ t('My orders') }}</Link>
        </template>

        <div v-if="products.data.length" class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
            <Link
                v-for="product in products.data"
                :key="product.id"
                :href="route('shop.show', product.slug)"
                class="card group overflow-hidden transition-shadow hover:shadow-raised"
            >
                <ProductPhoto :product="product" />

                <div class="p-3 sm:p-4">
                    <h2 class="line-clamp-2 text-sm font-semibold text-ink group-hover:text-brand-700 sm:text-base">{{ product.name }}</h2>
                    <p class="mt-1 text-lg font-bold text-ink">{{ money(product.price) }}</p>
                    <p v-if="product.stock === 0" class="text-xs font-medium text-danger-700">{{ t('Out of stock') }}</p>
                </div>
            </Link>
        </div>

        <EmptyState v-else :title="t('The shelves are empty')" :description="t('We are still choosing what to sell. Look again soon.')" />

        <PaginationLinks class="mt-6" :paginator="products" noun="products" />
    </SiteLayout>
</template>
