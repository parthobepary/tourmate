<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import FormField from '@/Components/FormField.vue';
import StatusPill from '@/Components/StatusPill.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({
    ads: { type: Array, default: () => [] },
    balance: { type: Number, required: true },
    price_per_day: { type: Number, required: true },
    days: { type: Array, required: true },
});

const { t, number, money, date } = useLocale();

const form = useForm({
    title: '',
    link: '',
    days: props.days[0],
    image: null,
});

const preview = ref(null);
const fileInput = ref(null);
const price = computed(() => props.price_per_day * form.days);
const isShort = computed(() => price.value > props.balance);

function clearPreview() {
    if (preview.value) {
        URL.revokeObjectURL(preview.value);
    }

    preview.value = null;
}

function pick(event) {
    clearPreview();
    form.image = event.target.files?.[0] ?? null;

    if (form.image) {
        preview.value = URL.createObjectURL(form.image);
    }
}

function submit() {
    form.post(route('promotions.store'), {
        preserveScroll: true,
        onSuccess: (page) => {
            if (page.props.flash?.error) {
                return;
            }

            form.reset();
            clearPreview();
            fileInput.value.value = '';
        },
    });
}

function statusOf(ad) {
    return ad.status === 'approved' && ad.is_over ? 'over' : ad.status;
}

onBeforeUnmount(clearPreview);
</script>

<template>
    <SiteLayout :title="t('Submit an ad')" :description="t('Your banner on the home page, the destinations and the blog.')">
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <form class="card space-y-5 p-4 sm:p-7" @submit.prevent="submit">
                <FormField v-slot="{ id }" label="Banner" :error="form.errors.image" hint="1200 × 400 fits best. Anything else is cropped to that shape.">
                    <img v-if="preview" :src="preview" alt="" class="mb-3 aspect-[3/1] w-full rounded-lg object-cover">
                    <input
                        :id="id"
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-sm text-ink-muted file:mr-3 file:min-h-[2.5rem] file:rounded-lg file:border-0 file:bg-line file:px-4 file:font-semibold file:text-ink"
                        required
                        @change="pick"
                    >
                </FormField>

                <FormField v-slot="{ id }" label="What it is for" :error="form.errors.title">
                    <input :id="id" v-model="form.title" type="text" class="input" maxlength="120" required>
                </FormField>

                <FormField v-slot="{ id }" label="Where it leads" :error="form.errors.link">
                    <input :id="id" v-model="form.link" type="url" class="input" placeholder="https://" maxlength="500" required>
                </FormField>

                <div>
                    <p class="label mb-1.5">{{ t('How long') }}</p>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4" role="radiogroup" :aria-label="t('How long')">
                        <button
                            v-for="length in days"
                            :key="length"
                            type="button"
                            role="radio"
                            class="rounded-lg border px-3 py-2.5 text-left"
                            :class="form.days === length ? 'border-brand-600 bg-brand-50' : 'border-line hover:bg-surface-sunken'"
                            :aria-checked="form.days === length"
                            @click="form.days = length"
                        >
                            <span class="block text-sm font-semibold text-ink">{{ number(length) }} {{ t('days') }}</span>
                            <span class="block text-sm text-ink-muted">{{ money(price_per_day * length) }}</span>
                        </button>
                    </div>

                    <p v-if="form.errors.days" class="mt-1 text-xs font-medium text-danger-600">{{ form.errors.days }}</p>
                </div>

                <p v-if="isShort" class="rounded-lg bg-amber-100 p-3 text-sm text-ink">
                    {{ t('Your wallet has') }} {{ money(balance) }}.
                    <Link :href="route('wallet.index')" class="link-brand">{{ t('Add money') }}</Link>
                </p>

                <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="form.processing || isShort">
                    {{ t('Pay and send') }}: {{ money(price) }}
                </button>

                <p class="text-xs text-ink-muted">
                    {{ t('The days start when a moderator approves the ad. If it is turned down, all the money goes back to your wallet.') }}
                </p>
            </form>

            <section class="card p-4 sm:p-5">
                <h2 class="section-title">{{ t('Your ads') }}</h2>

                <ul v-if="ads.length" class="mt-3 space-y-5">
                    <li v-for="ad in ads" :key="ad.id">
                        <img :src="ad.image_url" :alt="ad.title" class="aspect-[3/1] w-full rounded-lg object-cover" loading="lazy">

                        <div class="mt-2 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink">{{ ad.title }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ number(ad.days) }} {{ t('days') }}, {{ money(ad.price) }}<template v-if="ad.ends_at">, {{ t('until') }} {{ date(ad.ends_at) }}</template>
                                </p>
                                <p v-if="ad.review_note" class="mt-1 text-xs text-danger-700">{{ ad.review_note }}</p>
                            </div>

                            <StatusPill :status="statusOf(ad)" />
                        </div>
                    </li>
                </ul>

                <p v-else class="mt-2 text-sm text-ink-muted">{{ t('Nothing yet.') }}</p>
            </section>
        </div>
    </SiteLayout>
</template>
