<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { useLocale } from '@/Composables/useLocale';
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

defineProps({
    topups: { type: Array, default: () => [] },
    ads: { type: Array, default: () => [] },
});

const { money, date } = useLocale();

const busy = ref(false);
const notes = reactive({});

function send(url, data) {
    busy.value = true;

    router.patch(url, data, {
        preserveScroll: true,
        onFinish: () => { busy.value = false; },
    });
}
</script>

<template>
    <Head title="Wallet and ads" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Wallet and ads" description="Find each payment in your own bKash or Nagad messages before you add it." width="max-w-5xl" />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-5 page-gutter">
                <ModerationNav />

                <section class="space-y-3">
                    <h2 class="section-title">Payments to check</h2>

                    <article v-for="topup in topups" :key="topup.id" class="card flex flex-wrap items-center gap-3 p-4">
                        <div class="min-w-0 flex-1 basis-64">
                            <p class="text-lg font-bold text-ink">{{ money(topup.amount) }}</p>
                            <p class="text-sm text-ink">
                                {{ topup.method }}, transaction <strong class="select-all">{{ topup.reference }}</strong>, sent from {{ topup.sender }}
                            </p>
                            <p class="text-sm text-ink-muted">{{ topup.user?.name }}, {{ date(topup.created_at) }}</p>
                        </div>

                        <button type="button" class="btn-primary" :disabled="busy" @click="send(route('moderation.topups.update', topup.id), { status: 'approved' })">
                            Money arrived, add it
                        </button>
                        <button type="button" class="btn-secondary" :disabled="busy" @click="send(route('moderation.topups.update', topup.id), { status: 'rejected' })">
                            Not found
                        </button>
                    </article>

                    <p v-if="! topups.length" class="card p-8 text-center text-sm text-ink-muted">No payments waiting.</p>
                </section>

                <section class="space-y-3">
                    <h2 class="section-title">Ads to check</h2>

                    <article v-for="ad in ads" :key="ad.id" class="card p-4">
                        <img :src="ad.image_url" :alt="ad.title" class="aspect-[3/1] w-full max-w-xl rounded-lg object-cover" loading="lazy">

                        <p class="mt-3 font-semibold text-ink">{{ ad.title }}</p>
                        <p class="break-all text-sm"><a :href="ad.link" target="_blank" rel="noopener nofollow" class="link-brand">{{ ad.link }}</a></p>
                        <p class="text-sm text-ink-muted">{{ ad.user?.name }}, {{ ad.days }} days, {{ money(ad.price) }} paid</p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <input v-model="notes[ad.id]" type="text" maxlength="250" class="input min-w-0 flex-1 basis-56" placeholder="Why, if you turn it down" aria-label="Why, if you turn it down">
                            <button type="button" class="btn-primary" :disabled="busy" @click="send(route('moderation.promotions.update', ad.id), { status: 'approved' })">Approve</button>
                            <button type="button" class="btn-secondary" :disabled="busy" @click="send(route('moderation.promotions.update', ad.id), { status: 'rejected', review_note: notes[ad.id] || null })">
                                Turn down and refund
                            </button>
                        </div>
                    </article>

                    <p v-if="! ads.length" class="card p-8 text-center text-sm text-ink-muted">No ads waiting.</p>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
