<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import FormField from '@/Components/FormField.vue';
import { useLocale } from '@/Composables/useLocale';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // Only what has been filled in. An empty list arrives as an array.
    contact: { type: [Object, Array], default: () => ({}) },
    sender: { type: Object, default: null },
});

const { t } = useLocale();

const form = useForm({
    name: props.sender?.name ?? '',
    email: props.sender?.email ?? '',
    subject: '',
    body: '',
    website: '',
});

const ways = computed(() => [
    { key: 'email', label: 'Email', href: `mailto:${props.contact.email}` },
    { key: 'phone', label: 'Phone', href: `tel:${props.contact.phone}` },
    { key: 'address', label: 'Address' },
    { key: 'facebook', label: 'Facebook', href: props.contact.facebook, text: 'Facebook' },
    { key: 'youtube', label: 'YouTube', href: props.contact.youtube, text: 'YouTube' },
].filter((way) => props.contact[way.key]));

function submit() {
    form.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: (page) => {
            if (! page.props.flash?.error) {
                form.reset('subject', 'body');
            }
        },
    });
}
</script>

<template>
    <SiteLayout :title="t('Contact')" :description="t('A question, a mistake you found, or something that went wrong. Tell us.')">
        <div class="grid items-start gap-5" :class="ways.length ? 'lg:grid-cols-[minmax(0,1fr)_20rem]' : ''">
            <form class="card max-w-3xl space-y-5 p-4 sm:p-7" @submit.prevent="submit">
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField v-slot="{ id }" label="Your name" :error="form.errors.name">
                        <input :id="id" v-model="form.name" type="text" class="input" maxlength="120" autocomplete="name" required>
                    </FormField>

                    <FormField v-slot="{ id }" label="Your email" :error="form.errors.email" hint="So we can answer you.">
                        <input :id="id" v-model="form.email" type="email" class="input" autocomplete="email" required>
                    </FormField>
                </div>

                <FormField v-slot="{ id }" label="Subject" optional :error="form.errors.subject">
                    <input :id="id" v-model="form.subject" type="text" class="input" maxlength="200">
                </FormField>

                <FormField v-slot="{ id }" label="Your message" :error="form.errors.body">
                    <textarea :id="id" v-model="form.body" rows="7" class="input" minlength="10" maxlength="5000" required />
                </FormField>

                <!-- Not for people. A script fills it in and gives itself away. -->
                <input v-model="form.website" type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="form.processing">{{ t('Send message') }}</button>
            </form>

            <dl v-if="ways.length" class="card divide-y divide-line px-5">
                <div v-for="way in ways" :key="way.key" class="py-4">
                    <dt class="text-sm text-ink-muted">{{ t(way.label) }}</dt>
                    <dd class="mt-0.5 break-words font-medium text-ink">
                        <a v-if="way.href" :href="way.href" class="link-brand">{{ way.text ?? contact[way.key] }}</a>
                        <template v-else>{{ contact[way.key] }}</template>
                    </dd>
                </div>
            </dl>
        </div>
    </SiteLayout>
</template>
