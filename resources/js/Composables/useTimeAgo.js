/**
 * How long ago something happened, the short way: "5m", "3h", "2d".
 *
 * Anything older than a week is written as a date.
 *
 * @param {string|null} value
 */
export function timeAgo(value) {
    if (! value) {
        return '';
    }

    const then = new Date(value);
    const minutes = Math.floor((Date.now() - then.getTime()) / 60000);

    if (Number.isNaN(minutes)) {
        return '';
    }

    if (minutes < 1) {
        return 'Just now';
    }

    if (minutes < 60) {
        return `${minutes}m`;
    }

    if (minutes < 1440) {
        return `${Math.floor(minutes / 60)}h`;
    }

    if (minutes < 10080) {
        return `${Math.floor(minutes / 1440)}d`;
    }

    return then.toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: then.getFullYear() === new Date().getFullYear() ? undefined : 'numeric',
    });
}
