import { onBeforeUnmount, onMounted } from 'vue';
import { unwatchConversation, watchConversation } from './useEchoChannel';

/**
 * Subscribes to every room in the inbox, so the unread badges move
 * without a refresh.
 */
export function useInbox(conversations, onMessage) {
    const watched = [];

    onMounted(() => {
        if (! window.Echo) {
            return;
        }

        conversations.value.forEach((conversation) => {
            const channel = watchConversation(conversation.id);

            // The leading dot matters: without it Echo escapes the dot in
            // the event name and never matches what the server broadcasts.
            channel.listen('.message.sent', (payload) => {
                onMessage(conversation.id, payload.message);
            });

            watched.push(conversation.id);
        });
    });

    onBeforeUnmount(() => {
        watched.forEach((id) => unwatchConversation(id));
        watched.length = 0;
    });
}
