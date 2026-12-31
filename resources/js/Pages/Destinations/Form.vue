<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import FormField from '@/Components/FormField.vue';
import PhotoUploader from '@/Components/PhotoUploader.vue';
import { useLocale } from '@/Composables/useLocale';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // Given when an existing one is being changed.
    destination: { type: Object, default: null },
    categories: { type: Object, required: true },
    districts: { type: Array, required: true },
});

const { t, districtName } = useLocale();

const isLoggedIn = computed(() => Boolean(usePage().props.auth?.user));

const form = useForm({
    contributor_name: '',
    contributor_email: '',
    name: props.destination?.name ?? '',
    category: props.destination?.category ?? '',
    district: props.destination?.district ?? '',
    upazila: props.destination?.upazila ?? '',
    address: props.destination?.address ?? '',
    map_url: props.destination?.map_url ?? '',
    video_url: props.destination?.video_url ?? '',
    body: props.destination?.body ?? '',
    photos: [],
    remove_photos: [],
    website: '',
});

const photoError = computed(() => Object.entries(form.errors).find(([key]) => key.startsWith('photos'))?.[1]);

// A page to start from, so nobody faces an empty box.
const outline = computed(() => [
    'How to get there', 'What it costs', 'What to see', 'Where to eat and stay', 'Good to know',
].map((heading) => `## ${t(heading)}\n\n`).join('\n'));

function useOutline() {
    form.body = `${form.body.trim()}\n\n${outline.value}`.trimStart();
}

function submit() {
    if (props.destination) {
        // PHP only reads files from a POST, so the PATCH is named in the form.
        form.transform((data) => ({ ...data, _method: 'patch' }))
            .post(route('destinations.update', props.destination.slug));

        return;
    }

    form.post(route('destinations.store'));
}
</script>

<template>
    <SiteLayout
        :title="t(destination ? 'Change this place' : 'Add a place')"
        :description="t('Write it for somebody who has never been. A moderator reads it before it goes up.')"
    >
        <form class="card max-w-3xl space-y-8 p-4 sm:p-7" @submit.prevent="submit">
            <fieldset v-if="! isLoggedIn" class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-3 text-lg font-bold text-ink">{{ t('About you') }}</legend>

                <FormField v-slot="{ id }" label="Your name" :error="form.errors.contributor_name" hint="Shown at the end of the page.">
                    <input :id="id" v-model="form.contributor_name" type="text" class="input" maxlength="120" autocomplete="name" required>
                </FormField>

                <FormField v-slot="{ id }" label="Your email" :error="form.errors.contributor_email" hint="Only the moderator sees this.">
                    <input :id="id" v-model="form.contributor_email" type="email" class="input" autocomplete="email" required>
                </FormField>
            </fieldset>

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-3 text-lg font-bold text-ink">{{ t('The place') }}</legend>

                <FormField v-slot="{ id }" class="sm:col-span-2" label="Name of the place" :error="form.errors.name">
                    <input :id="id" v-model="form.name" type="text" class="input" maxlength="200" required>
                </FormField>

                <FormField v-slot="{ id }" label="Kind of place" :error="form.errors.category">
                    <select :id="id" v-model="form.category" class="input" required>
                        <option value="" disabled>{{ t('Pick one') }}</option>
                        <option v-for="(label, key) in categories" :key="key" :value="key">{{ t(label) }}</option>
                    </select>
                </FormField>

                <FormField v-slot="{ id }" label="District" :error="form.errors.district">
                    <select :id="id" v-model="form.district" class="input" required>
                        <option value="" disabled>{{ t('Pick one') }}</option>
                        <option v-for="district in districts" :key="district.name" :value="district.name">
                            {{ districtName(district) }}
                        </option>
                    </select>
                </FormField>

                <FormField v-slot="{ id }" label="Upazila or thana" optional :error="form.errors.upazila">
                    <input :id="id" v-model="form.upazila" type="text" class="input" maxlength="120">
                </FormField>

                <FormField v-slot="{ id }" label="Address" optional :error="form.errors.address">
                    <input :id="id" v-model="form.address" type="text" class="input" maxlength="250">
                </FormField>

                <FormField v-slot="{ id }" label="Google Maps link" optional :error="form.errors.map_url">
                    <input :id="id" v-model="form.map_url" type="url" class="input" placeholder="https://maps.app.goo.gl/…">
                </FormField>

                <FormField v-slot="{ id }" label="YouTube link" optional :error="form.errors.video_url">
                    <input :id="id" v-model="form.video_url" type="url" class="input" placeholder="https://youtu.be/…">
                </FormField>
            </fieldset>

            <div>
                <FormField
                    v-slot="{ id }"
                    label="What should people know?"
                    :error="form.errors.body"
                    hint="Start a line with ## for a heading, or with - for a list."
                >
                    <textarea :id="id" v-model="form.body" rows="14" class="input leading-relaxed" minlength="50" maxlength="20000" required />
                </FormField>

                <button type="button" class="btn-ghost mt-2" @click="useOutline">{{ t('Give me headings to fill in') }}</button>
            </div>

            <div>
                <p class="label">{{ t('Photos') }}</p>
                <p class="hint mb-3">{{ t('Up to ten, and only ones you took yourself. The first is the cover.') }}</p>

                <PhotoUploader :form="form" :limit="10" :existing="destination?.photos ?? []" />
                <p v-if="photoError" class="mt-1 text-xs font-medium text-danger-600">{{ photoError }}</p>
            </div>

            <!-- Not for people. A script fills it in and gives itself away. -->
            <input v-model="form.website" type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

            <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="form.processing">
                {{ t(destination ? 'Save' : 'Send it in') }}
            </button>
        </form>
    </SiteLayout>
</template>
