<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import FormField from '@/Components/FormField.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import StatusPill from '@/Components/StatusPill.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    balance: { type: Number, required: true },
    transactions: { type: Object, required: true },
    // The ways to pay that are set up. An empty list arrives as an array.
    methods: { type: [Object, Array], default: () => ({}) },
    min: { type: Number, required: true },
    max: { type: Number, required: true },
});

const { t, money, date } = useLocale();

const methodKeys = computed(() => Object.keys(props.methods));

const form = useForm({
    method: methodKeys.value[0] ?? '',
    amount: '',
    sender: '',
    reference: '',
});

const labels = { topup: 'Money added', ad: 'Paid for an ad', refund: 'Ad refund' };

function submit() {
    form.post(route('wallet.topup'), {
        preserveScroll: true,
        onSuccess: () => form.reset('amount', 'reference'),
    });
}
</script>

<template>
    <SiteLayout :title="t('My wallet')" :description="t('Money you can spend on ads here.')">
        <div class="grid items-start gap-5 lg:grid-cols-[22rem_minmax(0,1fr)]">
            <div class="space-y-5">
                <section class="rounded-2xl bg-brand-800 p-6 text-white">
                    <p class="text-sm text-brand-100">{{ t('Balance') }}</p>
                    <p class="mt-1 text-4xl font-bold">{{ money(balance) }}</p>

                    <Link :href="route('promotions.index')" class="btn mt-5 bg-white text-brand-800 hover:bg-brand-50">
                        {{ t('Submit an ad') }}
                    </Link>
                </section>

                <section class="card p-4 sm:p-5">
                    <h2 class="section-title">{{ t('Add money') }}</h2>

                    <p v-if="! methodKeys.length" class="mt-2 text-sm text-ink-muted">
                        {{ t('Adding money is not open yet.') }}
                    </p>

                    <form v-else class="mt-4 space-y-4" @submit.prevent="submit">
                        <div class="flex gap-2" role="radiogroup" :aria-label="t('How you paid')">
                            <button
                                v-for="key in methodKeys"
                                :key="key"
                                type="button"
                                role="radio"
                                class="min-h-[2.75rem] flex-1 rounded-lg border text-sm font-semibold"
                                :class="form.method === key ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-line text-ink hover:bg-surface-sunken'"
                                :aria-checked="form.method === key"
                                @click="form.method = key"
                            >
                                {{ methods[key].label }}
                            </button>
                        </div>

                        <p class="rounded-lg bg-surface-sunken p-3 text-sm text-ink">
                            {{ t('Send the money to this number first, then fill this in:') }}
                            <strong class="block select-all text-lg">{{ methods[form.method]?.number }}</strong>
                        </p>

                        <FormField v-slot="{ id }" label="Amount in taka" :error="form.errors.amount">
                            <input :id="id" v-model.number="form.amount" type="number" :min="min" :max="max" step="1" class="input" required>
                        </FormField>

                        <FormField v-slot="{ id }" label="The number you sent it from" :error="form.errors.sender">
                            <input :id="id" v-model="form.sender" type="tel" class="input" maxlength="40" required>
                        </FormField>

                        <FormField v-slot="{ id }" label="Transaction ID" :error="form.errors.reference" hint="It is in the message you got after paying.">
                            <input :id="id" v-model="form.reference" type="text" class="input uppercase" maxlength="60" autocomplete="off" required>
                        </FormField>

                        <button type="submit" class="btn-primary w-full" :disabled="form.processing">{{ t('I have sent it') }}</button>
                    </form>
                </section>
            </div>

            <section class="card p-4 sm:p-5">
                <h2 class="section-title">{{ t('What came in and went out') }}</h2>

                <ul v-if="transactions.data.length" class="mt-2 divide-y divide-line">
                    <li v-for="row in transactions.data" :key="row.id" class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-[15px] font-medium text-ink">{{ t(labels[row.type] ?? row.type) }}</p>
                            <p class="text-xs text-ink-muted">
                                {{ date(row.created_at) }}<template v-if="row.reference">, {{ row.reference }}</template>
                            </p>
                        </div>

                        <StatusPill v-if="row.status !== 'approved'" :status="row.status" />

                        <p
                            class="text-right font-semibold tabular-nums"
                            :class="[row.amount > 0 ? 'text-success-700' : 'text-ink', row.status === 'rejected' ? 'line-through opacity-60' : '']"
                        >
                            {{ row.amount > 0 ? '+' : '−' }}{{ money(Math.abs(row.amount)) }}
                        </p>
                    </li>
                </ul>

                <p v-else class="mt-3 text-sm text-ink-muted">{{ t('Nothing yet.') }}</p>

                <PaginationLinks class="mt-4" :paginator="transactions" noun="entries" />
            </section>
        </div>
    </SiteLayout>
</template>
