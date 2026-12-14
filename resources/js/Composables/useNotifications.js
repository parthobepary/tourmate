import { onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Listens on the signed-in person's own channel for live notifications.
 *
 * The notifications are kept in the page only — nothing is stored, and a
 * refresh clears them. The unread count in the nav is the count of
 * notifications this browser has not dismissed yet.
 */
export function useNotifications() {
    const notifications = ref([]);
    let channel = null;

    // A tab left open for days should not grow without limit.
    const LIMIT = 50;

    function dismiss(id) {
        notifications.value = notifications.value.filter(
            (notification) => notification.id !== id,
        );
    }

    function dismissAll() {
        notifications.value = [];
    }

    onMounted(() => {
        const userId = usePage().props.auth?.user?.id;

        if (! window.Echo || ! userId) {
            return;
        }

        // The name has to match the channel the server broadcasts on.
        channel = window.Echo.private(`App.Models.User.${userId}`);

        const EVENTS = [
            'interest.received',
            'interest.accepted',
            'post.liked',
            'post.commented',
            'user.followed',
            'user.mentioned',
            'trip.poll.created',
            'sos.alert.raised',
        ];

        EVENTS.forEach((name) => {
            channel.listen(`.${name}`, (payload) => {
                notifications.value = [
                    {
                        id: `${name}-${payload.id}-${Date.now()}`,
                        ...payload,
                    },
                    ...notifications.value,
                ].slice(0, LIMIT);
            });
        });
    });

    onBeforeUnmount(() => {
        if (channel) {
            [
                'interest.received',
                'interest.accepted',
                'post.liked',
                'post.commented',
                'user.followed',
                'user.mentioned',
                'trip.poll.created',
                'sos.alert.raised',
            ].forEach((name) => {
                channel.stopListening(`.${name}`);
            });

            channel = null;
        }
    });

    return { notifications, dismiss, dismissAll };
}
