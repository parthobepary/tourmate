<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/FormField.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import StatusPill from '@/Components/StatusPill.vue';
import { useLocale } from '@/Composables/useLocale';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    products: { type: Array, default: () => [] },
    orders: { type: Object, required: true },
});

const { money, date } = useLocale();

// The product in the form: null when it is closed, {} for a new one.
const editing = ref(null);

const form = useForm({ name: '', description: '', price: '', stock: 0, is_active: true, photo: null });

const actions = { confirmed: 'Confirm', delivered: 'Mark delivered', cancelled: 'Cancel' };

function open(product = {}) {
    editing.value = product;
    form.clearErrors();
    form.name = product.name ?? '';
    form.description = product.description ?? '';
    form.price = product.price ? product.price / 100 : '';
    form.stock = product.stock ?? 0;
    form.is_active = product.is_active ?? true;
    form.photo = null;
}

function submit() {
    const id = editing.value.id;

    form.transform((data) => ({ ...data, is_active: data.is_active ? 1 : 0, ...(id ? { _method: 'patch' } : {}) }))
        .post(id ? route('moderation.products.update', id) : route('moderation.products.store'), {
            preserveScroll: true,
            onSuccess: () => { editing.value = null; },
        });
}

function move(order, status) {
    router.patch(route('moderation.orders.update', order.id), { status }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Shop" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Shop" description="The orders that came in, and what is for sale." width="max-w-5xl" />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-5 page-gutter">
                <ModerationNav />

                <section class="space-y-3">
                    <h2 class="section-title">Orders</h2>

                    <article v-for="order in orders.data" :key="order.id" class="card flex flex-wrap items-center gap-3 p-4">
                        <div class="min-w-0 flex-1 basis-64">
                            <p class="font-semibold text-ink">{{ order.quantity }} × {{ order.product_name }}, {{ money(order.total) }}</p>
                            <p class="text-sm text-ink">{{ order.name }}, <a :href="`tel:${order.phone}`" class="link-brand">{{ order.phone }}</a></p>
                            <p class="break-words text-sm text-ink-muted">{{ order.address }}</p>
                            <p v-if="order.note" class="break-words text-sm text-ink-muted">Note: {{ order.note }}</p>
                            <p class="text-xs text-ink-muted">{{ date(order.created_at) }}</p>
                        </div>

                        <StatusPill :status="order.status === 'pending' ? 'ordered' : order.status" />

                        <button
                            v-for="status in order.next"
                            :key="status"
                            type="button"
                            :class="status === 'cancelled' ? 'btn-secondary' : 'btn-primary'"
                            @click="move(order, status)"
                        >
                            {{ actions[status] }}
                        </button>
                    </article>

                    <p v-if="! orders.data.length" class="card p-8 text-center text-sm text-ink-muted">No orders yet.</p>

                    <PaginationLinks :paginator="orders" noun="orders" />
                </section>

                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="section-title">Products</h2>
                        <button v-if="! editing" type="button" class="btn-primary" @click="open()">Add a product</button>
                    </div>

                    <form v-if="editing" :key="editing.id ?? 'new'" class="card space-y-4 p-4 sm:p-6" @submit.prevent="submit">
                        <FormField v-slot="{ id }" label="Name" :error="form.errors.name">
                            <input :id="id" v-model="form.name" type="text" class="input" maxlength="200" required>
                        </FormField>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <FormField v-slot="{ id }" label="Price in taka" :error="form.errors.price">
                                <input :id="id" v-model="form.price" type="number" min="1" step="0.01" class="input" required>
                            </FormField>

                            <FormField v-slot="{ id }" label="In stock" :error="form.errors.stock">
                                <input :id="id" v-model.number="form.stock" type="number" min="0" class="input" required>
                            </FormField>
                        </div>

                        <FormField v-slot="{ id }" label="Description" optional :error="form.errors.description">
                            <textarea :id="id" v-model="form.description" rows="5" class="input" maxlength="5000" />
                        </FormField>

                        <FormField v-slot="{ id }" label="Photo" optional :error="form.errors.photo">
                            <input :id="id" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm" @change="form.photo = $event.target.files[0] ?? null">
                        </FormField>

                        <label class="flex min-h-[2.5rem] items-center gap-2.5 text-sm text-ink">
                            <input v-model="form.is_active" type="checkbox" class="size-4 rounded border-line-strong text-brand-600">
                            Show it in the shop
                        </label>

                        <div class="flex gap-2">
                            <button type="submit" class="btn-primary" :disabled="form.processing">Save</button>
                            <button type="button" class="btn-secondary" @click="editing = null">Cancel</button>
                        </div>
                    </form>

                    <article v-for="product in products" :key="product.id" class="card flex items-center gap-3 p-3">
                        <img v-if="product.photo_url" :src="product.photo_url" alt="" class="size-14 rounded-lg object-cover" loading="lazy">

                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ink">{{ product.name }}</p>
                            <p class="text-sm text-ink-muted">
                                {{ money(product.price) }}, {{ product.stock }} in stock<template v-if="! product.is_active">, hidden</template>
                            </p>
                        </div>

                        <button type="button" class="btn-secondary" @click="open(product)">Edit</button>
                    </article>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
