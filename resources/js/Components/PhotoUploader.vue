<script setup>
import { computed } from 'vue';
import { usePhotoPreview } from '@/Composables/usePhotoPreview';

/**
 * A multi-file photo picker with a grid of previews.
 *
 * The files are written into the form field as a whole array, because
 * `useForm` only sends the keys it was created with.
 */
const props = defineProps({
    form: { type: Object, required: true },
    field: { type: String, default: 'photos' },
    limit: { type: Number, default: 9 },
    // The photos already on the trip, so an edit can show them.
    existing: { type: Array, default: () => [] },
});

const emit = defineEmits(['open']);

const { fileInput, items, pick, remove } = usePhotoPreview(props.form, props.field, props.limit);

// The saved photos that are staying. Taking one off writes its id into
// the form's `remove_photos`, and the server deletes only those.
const kept = computed(() => props.existing.filter(
    (photo) => ! (props.form.remove_photos ?? []).includes(photo.id),
));

const room = computed(() => props.limit - kept.value.length - items.value.length);

function removeExisting(photo) {
    props.form.remove_photos = [...(props.form.remove_photos ?? []), photo.id];
}
</script>

<template>
    <div class="space-y-3">
        <!-- The photos already saved, plus the ones just picked. -->
        <div
            v-if="kept.length || items.length"
            class="grid grid-cols-3 gap-2 sm:grid-cols-4"
        >
            <div
                v-for="photo in kept"
                :key="`existing-${photo.id}`"
                class="relative overflow-hidden rounded-lg border border-line bg-surface-sunken"
            >
                <img
                    :src="photo.url"
                    alt=""
                    class="photo-tile"
                    loading="lazy"
                >

                <button
                    type="button"
                    class="absolute right-1 top-1 flex size-7 items-center justify-center rounded-full bg-stone-900/70 text-white"
                    :aria-label="`Remove photo ${photo.id}`"
                    @click="removeExisting(photo)"
                >
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div
                v-for="(item, index) in items"
                :key="`new-${index}`"
                class="relative overflow-hidden rounded-lg border border-line bg-surface-sunken"
            >
                <img
                    :src="item.url"
                    alt=""
                    class="photo-tile"
                >

                <button
                    type="button"
                    class="absolute right-1 top-1 flex size-7 items-center justify-center rounded-full bg-stone-900/70 text-white"
                    :aria-label="`Remove photo ${index + 1}`"
                    @click="remove(index)"
                >
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <button
            type="button"
            class="btn-secondary w-full"
            :disabled="room <= 0"
            @click="fileInput?.click()"
        >
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>

            {{ kept.length || items.length ? 'Add more photos' : 'Add photos' }}
        </button>

        <input
            ref="fileInput"
            type="file"
            class="hidden"
            accept="image/jpeg,image/png,image/webp"
            multiple
            @change="pick"
        >

        <p class="hint">
            Up to {{ limit }} photos. JPG, PNG or WebP, 4MB each. Photos are scaled down, not cropped.
        </p>
    </div>
</template>
