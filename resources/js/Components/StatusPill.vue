<script setup>
import { useLocale } from '@/Composables/useLocale';

defineProps({
    status: { type: String, required: true },
});

const { t } = useLocale();

const looks = {
    pending: ['Being checked', 'bg-amber-100 text-amber-600 ring-amber-200'],
    approved: ['Approved', 'bg-success-50 text-success-700 ring-success-100'],
    rejected: ['Not approved', 'bg-danger-50 text-danger-700 ring-danger-100'],
    ordered: ['Waiting for a call', 'bg-amber-100 text-amber-600 ring-amber-200'],
    confirmed: ['Confirmed', 'bg-brand-50 text-brand-700 ring-brand-100'],
    delivered: ['Delivered', 'bg-success-50 text-success-700 ring-success-100'],
    cancelled: ['Cancelled', 'bg-surface-sunken text-ink-muted ring-line'],
    over: ['Finished', 'bg-surface-sunken text-ink-muted ring-line'],
};
</script>

<template>
    <span class="pill shrink-0" :class="looks[status]?.[1]">{{ t(looks[status]?.[0] ?? status) }}</span>
</template>
