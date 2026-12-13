import { onBeforeUnmount, onMounted } from 'vue';
import { unwatchConversation, watchConversation } from './useEchoChannel';

/**
 * Subscribes to a room's live messages.
 *
 * Echo is only present if the app booted with it; when Reverb is not
 * running the subscription simply never fires and the page keeps working
 * off plain reloads.
 *
 * Returns a whisper() function for sending a typing notice, which is a
 * no-op when Echo is not there.
 */
export function useConversation(conversationId, onMessage, onTyping = null, onPollClaimed = null) {
    let channel = null;

    function whisper(event, payload) {
        channel?.whisper(event, payload);
    }

    onMounted(() => {
        if (! window.Echo || ! conversationId) {
            return;
        }

        channel = watchConversation(conversationId);

        // The leading dot matters: without it Echo escapes the dot in the
        // event name and never matches what the server broadcasts.
        channel.listen('.message.sent', (payload) => {
            onMessage(payload.message);
        });

        if (onTyping) {
            // A whisper is never stored — it only says somebody is typing.
            channel.listenForWhisper('typing', (payload) => {
                onTyping(payload);
            });
        }

        if (onPollClaimed) {
            channel.listen('.poll.claimed', (payload) => {
                onPollClaimed(payload);
            });
        }
    });

    onBeforeUnmount(() => {
        if (channel) {
            // The channel is shared, so the listener is taken off here
            // rather than leaving the channel.
            channel.stopListening('.message.sent');
            channel.stopListeningForWhisper('typing');
            channel.stopListening('.poll.claimed');
            unwatchConversation(conversationId);
            channel = null;
        }
    });

    return { whisper };
}
