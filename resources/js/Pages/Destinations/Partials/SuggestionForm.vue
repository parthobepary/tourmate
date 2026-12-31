<script setup>
import FormField from '@/Components/FormField.vue';
import PhotoUploader from '@/Components/PhotoUploader.vue';
import { useLocale } from '@/Composables/useLocale';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    slug: { type: String, required: true },
    isLoggedIn: { type: Boolean, default: false },
});

const { t } = useLocale();

const open = ref(false);
// Making the uploader again is what clears its previews.
const round = ref(0);

const form = useForm({
    contributor_name: '',
    contributor_email: '',
    body: '',
    photos: [],
    website: '',
});

function submit() {
    form.post(route('destinations.suggestions.store', props.slug), {
        preserveScroll: true,
        onSuccess: (page) => {
            // The rate limiter answers with a message rather than an error.
            if (page.props.flash?.error) {
                return;
            }

            form.reset();
            round.value += 1;
            open.value = false;
        },
    });
}
</script>

<template>
    <section class="card p-4">
        <h2 class="section-title">{{ t('Know something more?') }}</h2>
        <p class="mt-1 text-sm text-ink-muted">{{ t('A new fare, a better road, your own photos. We check it and add it to this page.') }}</p>

        <button v-if="! open" type="button" class="btn-secondary mt-3 w-full" @click="open = true">
            {{ t('Add to this page') }}
        </button>

        <form v-else class="mt-4 space-y-4" @submit.prevent="submit">
            <template v-if="! isLoggedIn">
                <FormField v-slot="{ id }" label="Your name" :error="form.errors.contributor_name">
                    <input :id="id" v-model="form.contributor_name" type="text" class="input" maxlength="120" autocomplete="name" required>
                </FormField>

                <FormField v-slot="{ id }" label="Your email" :error="form.errors.contributor_email" hint="Only the moderator sees this.">
                    <input :id="id" v-model="form.contributor_email" type="email" class="input" autocomplete="email" required>
                </FormField>
            </template>

            <FormField v-slot="{ id }" label="What should we add?" :error="form.errors.body">
                <textarea :id="id" v-model="form.body" rows="5" class="input" minlength="10" maxlength="5000" required />
            </FormField>

            <PhotoUploader :key="round" :form="form" :limit="5" />
            <p v-if="form.errors.photos" class="text-xs font-medium text-danger-600">{{ form.errors.photos }}</p>

            <!-- Not for people. A script fills it in and gives itself away. -->
            <input v-model="form.website" type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">{{ t('Send') }}</button>
        </form>
    </section>
</template>
