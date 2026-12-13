import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * The file picker and instant preview shared by the avatar and cover photo
 * fields. The picked file is written into the given form field, and the
 * preview URL is revoked when the file is replaced or cleared.
 *
 * @param {object} form       The Inertia form holding the file field.
 * @param {string} field      The form field the File object goes into.
 * @param {string} existing   The URL of the image already stored, if any.
 */
export function useImagePreview(form, field, existing = null) {
    const fileInput = ref(null);
    const previewUrl = ref(null);

    const shownUrl = computed(() => {
        if (previewUrl.value) {
            return previewUrl.value;
        }

        return existing;
    });

    function pick(event) {
        const file = event.target.files?.[0];

        if (!file) {
            return;
        }

        form[field] = file;

        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
        }

        previewUrl.value = URL.createObjectURL(file);
    }

    function clear() {
        form[field] = null;

        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
            previewUrl.value = null;
        }

        if (fileInput.value) {
            fileInput.value.value = '';
        }
    }

    onBeforeUnmount(() => {
        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
        }
    });

    return { fileInput, shownUrl, pick, clear };
}
