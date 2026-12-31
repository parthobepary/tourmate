<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import FormField from '@/Components/FormField.vue';
import RichText from '@/Components/RichText.vue';
import ProductPhoto from '@/Pages/Shop/Partials/ProductPhoto.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    product: { type: Object, required: true },
    // The signed-in person, or nothing.
    buyer: { type: Object, default: null },
});

const { t, number, money } = useLocale();

const form = useForm({
    quantity: 1,
    name: props.buyer?.name ?? '',
    phone: props.buyer?.phone ?? '',
    address: '',
    note: '',
});

function submit() {
    form.post(route('shop.order', props.product.slug), { preserveScroll: true });
}
</script>

<template>
    <SiteLayout :title="product.name" hide-heading>
        <div class="grid items-start gap-5 md:grid-cols-2">
            <div class="card overflow-hidden">
                <ProductPhoto :product="product" />
            </div>

            <div class="card p-4 sm:p-7">
                <Link :href="route('shop.index')" class="link-brand text-sm">{{ t('Shop') }}</Link>

                <h1 class="mt-2 text-2xl font-bold text-ink">{{ product.name }}</h1>
                <p class="mt-2 text-3xl font-bold text-ink">{{ money(product.price) }}</p>

                <p class="mt-1 text-sm" :class="product.stock ? 'text-success-700' : 'text-danger-700'">
                    <template v-if="product.stock">{{ number(product.stock) }} {{ t('in stock') }}</template>
                    <template v-else>{{ t('Out of stock') }}</template>
                </p>

                <RichText v-if="product.description" class="mt-5" :text="product.description" />

                <Link v-if="! buyer" :href="route('login')" class="btn-primary mt-6 w-full">{{ t('Log in to order') }}</Link>

                <form v-else-if="product.stock" class="mt-6 space-y-4 border-t border-line pt-6" @submit.prevent="submit">
                    <h2 class="text-lg font-bold text-ink">{{ t('Order it') }}</h2>

                    <FormField v-slot="{ id }" label="How many" :error="form.errors.quantity">
                        <input :id="id" v-model.number="form.quantity" type="number" min="1" :max="Math.min(20, product.stock)" class="input !w-28" required>
                    </FormField>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField v-slot="{ id }" label="Your name" :error="form.errors.name">
                            <input :id="id" v-model="form.name" type="text" class="input" maxlength="120" autocomplete="name" required>
                        </FormField>

                        <FormField v-slot="{ id }" label="Phone" :error="form.errors.phone">
                            <input :id="id" v-model="form.phone" type="tel" class="input" maxlength="40" autocomplete="tel" required>
                        </FormField>
                    </div>

                    <FormField v-slot="{ id }" label="Delivery address" :error="form.errors.address">
                        <textarea :id="id" v-model="form.address" rows="3" class="input" minlength="10" maxlength="500" autocomplete="street-address" required />
                    </FormField>

                    <FormField v-slot="{ id }" label="Note" optional :error="form.errors.note">
                        <input :id="id" v-model="form.note" type="text" class="input" maxlength="500">
                    </FormField>

                    <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                        {{ t('Order, pay on delivery') }}: {{ money(product.price * (form.quantity || 1)) }}
                    </button>

                    <p class="text-xs text-ink-muted">{{ t('We call to confirm the order and tell you the delivery charge first.') }}</p>
                </form>
            </div>
        </div>
    </SiteLayout>
</template>
