import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * Whether the traveller filters are narrowing the results.
 *
 * @param {object} filters
 * @returns {boolean}
 */
export function hasActivePartnerFilters(filters) {
    return Boolean(
        filters.q ||
            filters.travel_style ||
            filters.pace ||
            filters.budget_min ||
            filters.budget_max ||
            filters.interest ||
            filters.city,
    );
}

/**
 * The traveller directory's filters.
 *
 * The URL is the source of truth, exactly as the trip filters are: a
 * refresh rebuilds the form from it, and the back button rewinds it.
 * The form edits a local copy, which is written back to the URL when it
 * changes.
 *
 * @param {import('vue').Ref<object>} filters
 */
export function usePartnerFilters(filters) {
    // A filter that is not set comes as null, and a select with no
    // option for null shows nothing at all. An empty string is what its
    // "Any" option holds.
    const blanks = (values) => Object.fromEntries(
        Object.entries(values).map(([key, value]) => [key, value ?? '']),
    );

    const query = ref(blanks(filters.value));

    // The URL is the truth, so a back navigation or a cleared form has
    // to be reflected in the fields.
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
        router.get(route('partners.index'), clean(query.value), {
            preserveScroll: true,
        });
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

    // The selects and the numbers are explicit — they change rarely, so
    // there is no reason to fire a request on every keystroke there.
    function setNow(key, value) {
        query.value[key] = value;
        apply();
    }

    function reset() {
        query.value = {
            q: '',
            travel_style: '',
            pace: '',
            budget_min: '',
            budget_max: '',
            interest: '',
            city: '',
        };

        router.get(route('partners.index'), {}, { preserveScroll: true });
    }

    onBeforeUnmount(() => {
        clearTimeout(timer);
    });

    const hasFilters = computed(() => hasActivePartnerFilters(filters.value));

    return { query, hasFilters, apply, set, setNow, reset };
}
