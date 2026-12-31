<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/FormField.vue';
import { useLocale } from '@/Composables/useLocale';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    types: { type: Object, required: true },
    amenities: { type: Object, required: true },
});

const { t } = useLocale();

const form = useForm({
    name: '',
    type: 'hotel',
    description: '',
    phone: '',
    website: '',
    address: '',
    locality: '',
    destination: '',
    capacity: null,
    amenities: [],
});

function submit() {
    form.post(route('accommodations.provider.store'));
}
</script>

<template>
    <Head :title="t('Add a hotel')" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="t('Add a hotel')"
                :description="t('A hotel, resort or homestay you run. A moderator checks it before travellers see it.')"
                width="max-w-4xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl page-gutter">
                <form class="card space-y-5 p-4 sm:p-7" @submit.prevent="submit">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField v-slot="{ id }" label="Name of the property" :error="form.errors.name">
                            <input :id="id" v-model="form.name" type="text" class="input" maxlength="200" required>
                        </FormField>

                        <FormField v-slot="{ id }" label="Kind of place" :error="form.errors.type">
                            <select :id="id" v-model="form.type" class="input" required>
                                <option v-for="(label, key) in types" :key="key" :value="key">{{ t(label) }}</option>
                            </select>
                        </FormField>

                        <FormField v-slot="{ id }" label="Where travellers are going" :error="form.errors.destination" hint="Cox's Bazar, Sajek, Sylhet">
                            <input :id="id" v-model="form.destination" type="text" class="input" maxlength="200" required>
                        </FormField>

                        <FormField v-slot="{ id }" label="Area or town" optional :error="form.errors.locality">
                            <input :id="id" v-model="form.locality" type="text" class="input" maxlength="200">
                        </FormField>

                        <FormField v-slot="{ id }" class="sm:col-span-2" label="Address" optional :error="form.errors.address">
                            <input :id="id" v-model="form.address" type="text" class="input" maxlength="250">
                        </FormField>

                        <FormField v-slot="{ id }" label="Phone" :error="form.errors.phone">
                            <input :id="id" v-model="form.phone" type="tel" class="input" maxlength="40" required>
                        </FormField>

                        <FormField v-slot="{ id }" label="Website" optional :error="form.errors.website">
                            <input :id="id" v-model="form.website" type="url" class="input" placeholder="https://">
                        </FormField>

                        <FormField v-slot="{ id }" label="How many people it holds" optional :error="form.errors.capacity">
                            <input :id="id" v-model.number="form.capacity" type="number" min="1" max="1000" class="input">
                        </FormField>
                    </div>

                    <FormField v-slot="{ id }" label="About the property" optional :error="form.errors.description">
                        <textarea :id="id" v-model="form.description" rows="5" class="input" maxlength="2000" />
                    </FormField>

                    <fieldset>
                        <legend class="label mb-2">{{ t('What it has') }}</legend>

                        <div class="grid gap-x-4 gap-y-1 sm:grid-cols-3">
                            <label v-for="(label, key) in amenities" :key="key" class="flex min-h-[2.5rem] items-center gap-2.5 text-sm text-ink">
                                <input v-model="form.amenities" type="checkbox" :value="key" class="size-4 rounded border-line-strong text-brand-600">
                                {{ t(label) }}
                            </label>
                        </div>
                    </fieldset>

                    <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="form.processing">{{ t('Send it in') }}</button>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
