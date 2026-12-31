import { ref } from 'vue';
import bn from '@/lang/bn';

const STORAGE_KEY = 'pothik.locale';

// Shared by the whole app, so the switch changes every part at once.
const locale = ref(read());

function read() {
    try {
        return localStorage.getItem(STORAGE_KEY) === 'bn' ? 'bn' : 'en';
    } catch {
        return 'en';
    }
}

function setLocale(next) {
    locale.value = next === 'bn' ? 'bn' : 'en';
    document.documentElement.lang = locale.value;

    try {
        localStorage.setItem(STORAGE_KEY, locale.value);
    } catch {
        // A private window may refuse. The switch still works until the
        // tab is closed.
    }
}

document.documentElement.lang = locale.value;

/**
 * The words on the page, in the language the reader picked.
 *
 * The English text is its own key. A phrase that is not in the Bangla
 * list is shown in English rather than left out.
 */
export function useLocale() {
    const t = (text) => (locale.value === 'bn' ? bn[text] ?? text : text);
    const tag = () => (locale.value === 'bn' ? 'bn-BD' : 'en-IN');

    return {
        locale,
        setLocale,
        t,
        number: (value) => new Intl.NumberFormat(tag()).format(value ?? 0),
        // Money is kept in paisa.
        money: (paisa) => `৳${new Intl.NumberFormat(tag(), { maximumFractionDigits: 2 }).format((paisa ?? 0) / 100)}`,
        date: (value) => (value
            ? new Intl.DateTimeFormat(locale.value === 'bn' ? 'bn-BD' : 'en-GB', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(value))
            : ''),
        districtName: (item) => (locale.value === 'bn' ? item.district_bn ?? item.name_bn : item.district ?? item.name),
    };
}
