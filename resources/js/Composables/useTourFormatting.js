import { computed, toRef } from 'vue';

/**
 * Formatting shared by the trip card and the trip detail page, so the same
 * trip reads the same way wherever it appears.
 */
export function useTourFormatting(tour) {
    // toRef keeps the computeds tied to the prop, so they refresh if the
    // trip changes underneath them.
    const current = toRef(tour);

    const formatDate = (date) =>
        new Date(date).toLocaleDateString(undefined, {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });

    const dateRange = computed(
        () =>
            `${formatDate(current.value.start_date)} – ${formatDate(current.value.end_date)}`,
    );

    const duration = computed(() => {
        const start = new Date(current.value.start_date);
        const end = new Date(current.value.end_date);

        const days = Math.round((end - start) / 86400000) + 1;

        return `${days} ${days === 1 ? 'day' : 'days'}`;
    });

    const budget = computed(() => {
        const min = Number(current.value.budget_min) || null;
        const max = Number(current.value.budget_max) || null;

        if (min && max) {
            return `${min.toLocaleString()} – ${max.toLocaleString()} BDT`;
        }

        if (min) {
            return `From ${min.toLocaleString()} BDT`;
        }

        if (max) {
            return `Up to ${max.toLocaleString()} BDT`;
        }

        return 'Not set';
    });

    const groupSize = computed(() => `Up to ${current.value.max_members} people`);

    // How many places are still free. The server counts the accepted
    // travellers once and ships the number, so the same wording appears on
    // the card and on the detail page.
    const seatsLeft = computed(() => Number(current.value.seats_left) || 0);

    const seatsLabel = computed(() =>
        seatsLeft.value === 0
            ? 'Full'
            : `${seatsLeft.value} ${seatsLeft.value === 1 ? 'seat' : 'seats'} left`,
    );

    return { dateRange, duration, budget, groupSize, seatsLeft, seatsLabel };
}
