import { onBeforeUnmount, ref } from 'vue';

/**
 * Copy a link to the clipboard and say so.
 *
 * The browser's clipboard API is only available on a secure origin and
 * only after the user has interacted with the page, so it is called
 * from a click handler and every failure falls back to telling the
 * reader the link so they can copy it by hand.
 *
 * The little "Copied" note is cleared on a timer, and the timer is
 * cleared when the component goes away, so an unmount cannot leave a
 * pending callback behind.
 *
 * @param {string}  message  The note shown once the link is copied.
 */
export function useCopyLink(message = 'Link copied') {
    const copied = ref(false);
    const failed = ref(false);

    let timer = null;

    function announce() {
        copied.value = true;
        failed.value = false;

        if (timer) {
            clearTimeout(timer);
        }

        timer = setTimeout(() => {
            copied.value = false;
            timer = null;
        }, 2500);
    }

    function reportFailure() {
        failed.value = true;
        copied.value = false;

        if (timer) {
            clearTimeout(timer);
        }

        timer = setTimeout(() => {
            failed.value = false;
            timer = null;
        }, 4000);
    }

    /**
     * Copy the given address.
     */
    async function copy(url) {
        try {
            if (! navigator.clipboard) {
                throw new Error('No clipboard.');
            }

            await navigator.clipboard.writeText(url);

            announce();
        } catch {
            reportFailure();
        }
    }

    onBeforeUnmount(() => {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
    });

    return { copied, failed, copy };
}
