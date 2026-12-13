/**
 * Echo shares one channel object per channel name. Two pages can want
 * the same room at once — the inbox watches every room for its unread
 * badge, and the room page watches one room for its messages. If either
 * of them called Echo.leave() on the way out, it would unsubscribe the
 * other one as well.
 *
 * So the channels are counted here, and Echo.leave() only happens once
 * the last person watching a channel has gone.
 */
const watchers = new Map();

export function channelName(conversationId) {
    return `conversation.${conversationId}`;
}

/**
 * Starts watching a room. Returns the shared channel.
 */
export function watchConversation(conversationId) {
    const name = channelName(conversationId);

    watchers.set(name, (watchers.get(name) ?? 0) + 1);

    return window.Echo.private(name);
}

/**
 * Stops watching a room, but only lets go of the channel once nobody is
 * watching it any more.
 */
export function unwatchConversation(conversationId) {
    const name = channelName(conversationId);
    const count = (watchers.get(name) ?? 1) - 1;

    if (count > 0) {
        watchers.set(name, count);
        return;
    }

    watchers.delete(name);
    window.Echo?.leave(name);
}

/**
 * The name of a trip's channel.
 */
export function tourChannelName(tourId) {
    return `tour.${tourId}`;
}

/**
 * Starts watching a trip's board. Returns the shared channel.
 */
export function watchTour(tourId) {
    const name = tourChannelName(tourId);

    watchers.set(name, (watchers.get(name) ?? 0) + 1);

    return window.Echo.private(name);
}

/**
 * Stops watching a trip's board, but only lets go of the channel once
 * nobody is watching it any more.
 */
export function unwatchTour(tourId) {
    const name = tourChannelName(tourId);
    const count = (watchers.get(name) ?? 1) - 1;

    if (count > 0) {
        watchers.set(name, count);
        return;
    }

    watchers.delete(name);
    window.Echo?.leave(name);
}
