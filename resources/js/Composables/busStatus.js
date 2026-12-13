/**
 * How a bus service and a booking read on screen.
 *
 * The same three labels and three badges were copied into three
 * components, which is how a bus class ends up called "Non-AC" in one
 * place and "Non Ac" in another.
 */

export const classLabels = {
    ac: 'AC',
    non_ac: 'Non-AC',
    sleeper: 'Sleeper',
};

/**
 * The badge a bus class is shown in.
 */
export const classClasses = {
    ac: 'bg-brand-50 text-brand-700 ring-brand-100',
    sleeper: 'bg-success-50 text-success-700 ring-success-100',
    non_ac: 'bg-surface-sunken text-ink-muted ring-line',
};

export const bookingStatusLabels = {
    planned: 'Planned',
    booked: 'Booked',
    cancelled: 'Cancelled',
};

export const bookingStatusClasses = {
    planned: 'bg-surface-sunken text-ink-muted ring-line',
    booked: 'bg-success-50 text-success-700 ring-success-100',
    cancelled: 'bg-danger-50 text-danger-700 ring-danger-100',
};

/**
 * How long a journey takes, in words.
 *
 * A whole hour is written "7h" and anything else "7h 30m".
 *
 * @param {number|null|undefined} minutes
 * @returns {string|null}
 */
export function formatDuration(minutes) {
    if (typeof minutes !== 'number' || ! Number.isFinite(minutes)) {
        return null;
    }

    const hours = Math.floor(minutes / 60);
    const remainder = minutes % 60;

    if (remainder === 0) {
        return `${hours}h`;
    }

    return `${hours}h ${remainder}m`;
}
