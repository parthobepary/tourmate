<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import StatusPill from '@/Components/StatusPill.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, router } from '@inertiajs/vue3';

defineProps({
    orders: { type: Object, required: true },
});

const { t, number, money, date } = useLocale();

function cancel(order) {
    router.post(route('shop.orders.cancel', order.id), {}, { preserveScroll: true });
}
</script>

<template>
    <SiteLayout :title="t('My orders')" :description="t('What you have ordered from the shop.')">
        <ul v-if="orders.data.length" class="space-y-3">
            <li v-for="order in orders.data" :key="order.id" class="card flex flex-wrap items-center gap-x-4 gap-y-3 p-4">
                <div class="min-w-0 flex-1 basis-56">
                    <p class="font-semibold text-ink">{{ order.product_name }}</p>
                    <p class="mt-0.5 text-sm text-ink-muted">
                        {{ number(order.quantity) }} × {{ money(order.unit_price) }}, {{ date(order.created_at) }}
                    </p>
                    <p class="mt-0.5 break-words text-sm text-ink-muted">{{ order.address }}</p>
                </div>

                <p class="text-lg font-bold text-ink">{{ money(order.total) }}</p>
                <StatusPill :status="order.status === 'pending' ? 'ordered' : order.status" />

                <button v-if="order.status === 'pending'" type="button" class="btn-ghost !text-danger-700" @click="cancel(order)">
                    {{ t('Cancel order') }}
                </button>
            </li>
        </ul>

        <EmptyState v-else :title="t('No orders yet')" :description="t('What you order will be listed here.')">
            <Link :href="route('shop.index')" class="btn-primary">{{ t('Go to the shop') }}</Link>
        </EmptyState>

        <PaginationLinks class="mt-6" :paginator="orders" noun="orders" />
    </SiteLayout>
</template>
