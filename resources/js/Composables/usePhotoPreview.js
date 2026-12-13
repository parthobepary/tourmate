import { onBeforeUnmount, ref } from 'vue';

/**
 * The file picker and instant previews for a multi-image field.
 *
 * `useImagePreview` handles a single file and is shared with the avatar
 * form, so this is a separate composable rather than a change to it.
 *
 * The picked files are written into the given form field as a whole
 * array. `useForm` only sends the keys it was created with, and a File
 * must never be deep-cloned on its own, so the array is always replaced
 * rather than mutated.
 *
 * @param {object} form   The Inertia form holding the file field.
 * @param {string} field  The form field the File objects go into.
 * @param {number} limit  The most files that may be picked.
 */
export function usePhotoPreview(form, field, limit = 9) {
    const fileInput = ref(null);
    // Each entry keeps its preview URL so it can be revoked on removal.
    const items = ref([]);

    function pick(event) {
        const files = Array.from(event.target.files ?? []);

        if (files.length === 0) {
            return;
        }

        const room = limit - items.value.length;

        if (room <= 0) {
            return;
        }

        const added = files.slice(0, room).map((file) => ({
            file,
            url: URL.createObjectURL(file),
        }));

        items.value = [...items.value, ...added];

        // The whole array is replaced, never mutated in place.
        form[field] = items.value.map((item) => item.file);

        if (fileInput.value) {
            fileInput.value.value = '';
        }
    }

    function remove(index) {
        const item = items.value[index];

        if (item) {
            URL.revokeObjectURL(item.url);
        }

        items.value = items.value.filter((_, position) => position !== index);

        form[field] = items.value.map((entry) => entry.file);
    }

    function clear() {
        items.value.forEach((item) => URL.revokeObjectURL(item.url));

        items.value = [];
        form[field] = [];
    }

    onBeforeUnmount(clear);

    return { fileInput, items, pick, remove, clear };
}
