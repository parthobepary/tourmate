<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * The form for putting a document into the trip's vault.
 *
 * The file is not sent through `useForm` — it is posted as a
 * `FormData`, the way the expense receipt is, because a file has to
 * travel as a file.
 */
const props = defineProps({
    tour: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    categoryLabels: { type: Object, default: () => ({}) },
    // The document being changed, or nothing for a new one.
    document: { type: Object, default: null },
});

const emit = defineEmits(['saved', 'cancelled']);

const form = useForm({
    title: '',
    label: '',
    category: 'ticket',
    is_offline_enabled: false,
    _method: props.document ? 'PATCH' : 'POST',
});

const file = ref(null);
const fileInput = ref(null);

/**
 * The category that means "this proves who somebody is".
 *
 * The server decides the sensitivity from the category, and the server
 * refuses to cache a sensitive document offline. The form says so here
 * rather than letting the traveller tick a box that will be ignored.
 */
const sensitiveCategory = computed(() => form.category === 'identity');

watch(
    () => props.document,
    (document) => {
        if (! document) {
            return;
        }

        form.title = document.title;
        form.label = document.label ?? '';
        form.category = document.category;
        form.is_offline_enabled = document.is_offline_enabled;
    },
    { immediate: true },
);

/**
 * A sensitive document is never cached offline by default, so the box
 * is turned off and disabled when the category changes.
 */
watch(sensitiveCategory, (isSensitive) => {
    if (isSensitive) {
        form.is_offline_enabled = false;
    }
});

function pick(event) {
    file.value = event.target.files?.[0] ?? null;
}

function clearFile() {
    file.value = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

/**
 * The file as a person would say it.
 */
const fileLabel = computed(() => {
    if (! file.value) {
        return null;
    }

    return `${file.value.name} — ${(file.value.size / 1024 / 1024).toFixed(1)} MB`;
});

function store() {
    if (! file.value) {
        form.setError('file', 'Choose a file to add.');

        return;
    }

    const data = new FormData();

    data.append('title', form.title);
    data.append('label', form.label ?? '');
    data.append('category', form.category);
    data.append('is_offline_enabled', form.is_offline_enabled ? '1' : '0');
    data.append('file', file.value);

    if (props.document) {
        data.append('_method', 'PATCH');
    }

    form
        .transform(() => data)
        .post(
            props.document
                ? route('tours.documents.update', [props.tour.slug, props.document.id])
                : route('tours.documents.store', props.tour.slug),
            {
                forceFormData: true,
                onSuccess: () => {
                    clearFile();
                    emit('saved');
                },
            },
        );
}
</script>

<template>
    <form class="space-y-4" @submit.prevent="store">
        <div>
            <label for="document-title" class="label">Name</label>

            <input
                id="document-title"
                v-model="form.title"
                type="text"
                placeholder="Bus ticket to Sreemangal"
                class="input mt-1.5"
            >

            <p v-if="form.errors.title" class="hint text-danger-600">
                {{ form.errors.title }}
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="document-category" class="label">Kind</label>

                <select id="document-category" v-model="form.category" class="input mt-1.5">
                    <option
                        v-for="category in categories"
                        :key="category"
                        :value="category"
                    >
                        {{ categoryLabels[category] ?? category }}
                    </option>
                </select>

                <p v-if="form.errors.category" class="hint text-danger-600">
                    {{ form.errors.category }}
                </p>
            </div>

            <div>
                <label for="document-label" class="label">Label (optional)</label>

                <input
                    id="document-label"
                    v-model="form.label"
                    type="text"
                    placeholder="Tickets"
                    class="input mt-1.5"
                >
            </div>
        </div>

        <div>
            <label for="document-file" class="label">File</label>

            <input
                id="document-file"
                ref="fileInput"
                type="file"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                class="input mt-1.5"
                @change="pick"
            >

            <p v-if="form.errors.file" class="hint text-danger-600">
                {{ form.errors.file }}
            </p>

            <p v-if="fileLabel" class="hint mt-1">
                {{ fileLabel }}

                <button type="button" class="btn-ghost ml-2" @click="clearFile">
                    Remove
                </button>
            </p>

            <p class="hint mt-1">
                A photo or a PDF, up to 10 MB.
            </p>
        </div>

        <!--
            The offline box is off, and stays off, for a document that
            proves who somebody is.
        -->
        <div class="rounded-lg border border-line bg-surface-sunken p-3">
            <label class="flex items-start gap-2">
                <input
                    v-model="form.is_offline_enabled"
                    type="checkbox"
                    class="mt-0.5"
                    :disabled="sensitiveCategory"
                >

                <span>
                    <span class="text-sm font-medium text-ink">
                        Keep this on my phone for offline
                    </span>

                    <span class="mt-0.5 block text-xs text-ink-muted">
                        The offline copy holds your plan — the itinerary,
                        the places, the checklist. A passport is never
                        put in it.
                    </span>
                </span>
            </label>

            <p v-if="sensitiveCategory" class="hint mt-2">
                A passport or identity document stays in the vault. It is
                never cached on a device.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary" :disabled="form.processing">
                {{ document ? 'Save' : 'Add to the vault' }}
            </button>

            <button type="button" class="btn-ghost" @click="emit('cancelled')">
                Cancel
            </button>
        </div>
    </form>
</template>
