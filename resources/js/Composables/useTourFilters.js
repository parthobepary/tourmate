import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * Whether the filters are narrowing the results. The status filter counts
 * only when it has been opened up to closed and done trips.
 */
export function hasActiveFilters(filters) {
    return Boolean(
        filters.q ||
            filters.destination ||
            filters.from ||
            filters.to ||
            filters.budget_min ||
            filters.budget_max ||
            filters.trip_type ||
            filters.min_seats ||
            filters.status === 'all',
    );
}

/**
 * The browse page's filters.
 *
 * The URL is the source of truth: a refresh rebuilds the form from it,
 * and the back button rewinds it. The form edits a local copy, which is
 * written back to the URL when it changes.
 */
export function useTourFilters(filters) {
    // A filter that is not set comes as null, and a select with no
    // option for null shows nothing at all. An empty string is what its
    // "Any" option holds.
    const blanks = (values) => Object.fromEntries(
        Object.entries(values).map(([key, value]) => [key, value ?? '']),
    );

    const query = ref(blanks(filters.value));

    // The URL is the truth, so a back navigation or a cleared form has to
    // be reflected in the fields.
    watch(filters, (value) => {
        query.value = blanks(value);
    });

    /**
     * A blank field should not be sent at all, so the URL only ever
     * carries the filters that are actually set.
     */
    function clean(values) {
        const cleaned = {};

        for (const [key, value] of Object.entries(values)) {
            if (value === null || value === undefined || value === '') {
                continue;
            }

            cleaned[key] = value;
        }

        return cleaned;
    }

    function apply() {
        // preserveScroll keeps the reader where they were, but the page
        // state is not preserved: the trip list has to be replaced with
        // the new results, and the form is rebuilt from the URL.
        router.get(route('tours.index'), clean(query.value), { preserveScroll: true });
    }

    // Text applies as you type, but only after a pause, so every
    // keystroke does not fire a request.
    let timer = null;

    function applyDebounced() {
        clearTimeout(timer);
        timer = setTimeout(apply, 350);
    }

    function set(key, value) {
        query.value[key] = value;
        applyDebounced();
    }

    // Dates and the budget are explicit — they change rarely, so there is
    // no reason to fire a request on every keystroke there.
    function setNow(key, value) {
        query.value[key] = value;
        apply();
    }

    function reset() {
        query.value = {
            q: '',
            destination: '',
            from: '',
            to: '',
            budget_min: '',
            budget_max: '',
            trip_type: '',
            min_seats: '',
            status: 'open',
        };

        router.get(route('tours.index'), {}, { preserveScroll: true });
    }

    onBeforeUnmount(() => {
        clearTimeout(timer);
    });

    const hasFilters = computed(() => hasActiveFilters(filters.value));

    return { query, hasFilters, apply, set, setNow, reset };
}
