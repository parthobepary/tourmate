import { onBeforeUnmount, ref } from 'vue';

/**
 * The photo picker for the chat composer.
 *
 * Unlike `usePhotoPreview`, this does not write into an Inertia form — the
 * chat posts with `router.post` and the files are handed over directly.
 * The picked files are still kept in a whole array, because a File must
 * never be the direct value of a cloned key.
 *
 * @param {number} limit The most photos that may be picked.
 */
export function useChatPhotos(limit = 6) {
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
    }

    function clear() {
        items.value.forEach((item) => URL.revokeObjectURL(item.url));

        items.value = [];
    }

    /**
     * Hand the picked photos over and empty the composer.
     *
     * The blob URLs belong to whoever is showing them last. The composer
     * shows a preview until the message is sent; after that the pending
     * message shows it, so the URLs move with it and are revoked when it
     * is dropped. Revoking them here would break the preview of a photo
     * that is about to be posted.
     *
     * @returns {{file: File, url: string}[]}
     */
    function take() {
        const taken = items.value;

        items.value = [];

        return taken;
    }

    /**
     * Put photos back into the composer.
     *
     * Used when a post fails: the photos go back where they were, with
     * the blob URLs they came with.
     *
     * @param {{file: File, url: string}[]} photos
     */
    function restore(photos) {
        items.value = [...items.value, ...photos];
    }

    onBeforeUnmount(clear);

    return { fileInput, items, pick, remove, clear, take, restore };
}
