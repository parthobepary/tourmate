/**
 * How times read on screen. Shared so a chat message and a notification
 * never disagree about the same moment.
 */

/**
 * The clock time of a moment, e.g. "2:45 pm".
 */
export function formatTime(iso) {
    if (! iso) {
        return '';
    }

    return new Date(iso).toLocaleTimeString(undefined, {
        hour: 'numeric',
        minute: '2-digit',
    });
}

/**
 * How long ago a moment was, e.g. "5m ago". Anything older than a week
 * is shown as a date instead.
 */
export function timeAgo(iso) {
    if (! iso) {
        return '';
    }

    const seconds = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);

    if (seconds < 60) {
        return 'just now';
    }

    if (seconds < 3600) {
        return `${Math.floor(seconds / 60)}m ago`;
    }

    if (seconds < 86400) {
        return `${Math.floor(seconds / 3600)}h ago`;
    }

    const days = Math.floor(seconds / 86400);

    if (days < 7) {
        return `${days}d ago`;
    }

    return new Date(iso).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
    });
}
