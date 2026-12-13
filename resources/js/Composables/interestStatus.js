/**
 * How an application's status reads on screen. The valid statuses
 * themselves come the server so the validator cannot drift apart.
 */
export const interestStatusLabels = {
    pending: 'Waiting',
    accepted: 'Accepted',
    rejected: 'Declined',
};

export const interestStatusClasses = {
    pending: 'bg-brand-50 text-brand-800 ring-brand-100',
    accepted: 'bg-success-50 text-success-700 ring-success-100',
    rejected: 'bg-surface-sunken text-ink-muted ring-line',
};
