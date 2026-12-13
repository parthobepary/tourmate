/**
 * How a trip's status reads on screen. The valid statuses themselves come
 * from the server so the form and the validator cannot drift apart.
 */
export const statusLabels = {
    open: 'Open for applicants',
    closed: 'Closed',
    done: 'Finished',
};

export const statusClasses = {
    open: 'bg-success-50 text-success-700 ring-success-100',
    closed: 'bg-surface-sunken text-ink-muted ring-line',
    done: 'bg-brand-50 text-brand-800 ring-brand-100',
};
