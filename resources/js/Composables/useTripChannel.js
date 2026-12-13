import { onBeforeUnmount, onMounted } from 'vue';
import { unwatchTour, watchTour } from './useEchoChannel';

/**
 * Subscribes to a trip's live board.
 *
 * Echo is only present if the app booted with it; when Reverb is not
 * running the subscription simply never fires and the page keeps working
 * off plain reloads.
 */
export function useTripChannel(tourId, onUpdate) {
    let channel = null;

    onMounted(() => {
        if (! window.Echo || ! tourId) {
            return;
        }

        channel = watchTour(tourId);

        // The leading dot matters: without it Echo escapes the dot in the
        // event name and never matches what the server broadcasts.
        channel.listen('.trip.updated', (payload) => {
            onUpdate(payload);
        });
    });

    onBeforeUnmount(() => {
        if (channel) {
            // The channel is shared, so the listener is taken off here
            // rather than leaving the channel.
            channel.stopListening('.trip.updated');
            unwatchTour(tourId);
            channel = null;
        }
    });
}
