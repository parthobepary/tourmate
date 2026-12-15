import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        // The composables hold the colour maps — the avatar palette, the
        // status pills — so their class names have to be scanned too.
        // Without this a class named only in a `.js` file is dropped and
        // the element renders with no colour at all.
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Segoe UI"', 'system-ui', '-apple-system', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // The brand scale is complete on purpose. `extend.colors`
                // merges with Tailwind's own scale, so a missing key does
                // not fail loudly — it falls through to Tailwind's shade
                // of that name, which is a different colour. Writing the
                // whole scale out keeps `brand-700` the colour this file
                // means it to be.
                brand: {
                    50: '#EBF5FF',
                    100: '#D8EAFF',
                    200: '#B3D4FF',
                    300: '#7DB5FF',
                    400: '#4593FF',
                    500: '#1877F2',
                    600: '#0866FF',
                    700: '#0757D6',
                    800: '#0A46A6',
                    900: '#0B3579',
                },

                surface: {
                    page: '#F0F2F5',
                    card: '#FFFFFF',
                    sunken: '#F0F2F5',
                },

                line: {
                    DEFAULT: '#E4E6EB',
                    strong: '#CED0D4',
                },

                ink: {
                    DEFAULT: '#080809',
                    muted: '#5C6066',
                    faint: '#777B81',
                },

                danger: {
                    50: '#FEF2F2',
                    100: '#FEE2E2',
                    600: '#DC2626',
                    700: '#B91C1C',
                },

                success: {
                    50: '#F0FDF4',
                    100: '#DCFCE7',
                    600: '#16A34A',
                    700: '#15803D',
                },

                // The avatar palette. A conversation with no photo still
                // needs to be told apart from the others at a glance, so
                // each one gets a colour of its own. These are the vivid
                // ones — they sit behind white initials, so the text is
                // always on a strong background.
                //
                // Each scale carries a `100` (the soft tint), a `200` and
                // a `400` (the wash and the bloom behind the panel), a `500`
                // (the vivid fill) and a `600` (the text colour). The whole
                // scale is written out so no stop falls through to
                // Tailwind's own shade of the same name.
                sky: {
                    100: '#E0F2FE',
                    200: '#BAE6FD',
                    400: '#38BDF8',
                    500: '#0EA5E9',
                    600: '#0284C7',
                },
                violet: {
                    100: '#EDE9FE',
                    200: '#DDD6FE',
                    400: '#A78BFA',
                    500: '#8B5CF6',
                    600: '#7C3AED',
                },
                pink: {
                    100: '#FCE7F3',
                    200: '#FBCFE8',
                    400: '#F472B6',
                    500: '#EC4899',
                    600: '#DB2777',
                },
                emerald: {
                    100: '#D1FAE5',
                    200: '#A7F3D0',
                    400: '#34D399',
                    500: '#10B981',
                    600: '#059669',
                },
                amber: {
                    100: '#FEF3C7',
                    200: '#FDE68A',
                    400: '#FBBF24',
                    500: '#F59E0B',
                    600: '#D97706',
                },
                indigo: {
                    100: '#E0E7FF',
                    200: '#C7D2FE',
                    400: '#818CF8',
                    500: '#6366F1',
                    600: '#4F46E5',
                },
                rose: {
                    100: '#FFE4E6',
                    200: '#FECDD3',
                    400: '#FB7185',
                    500: '#F43F5E',
                    600: '#E11D48',
                },
                teal: {
                    100: '#CCFBF1',
                    200: '#99F6E4',
                    400: '#2DD4BF',
                    500: '#14B8A6',
                    600: '#0D9488',
                },
            },

            boxShadow: {
                card: '0 1px 2px 0 rgb(0 0 0 / 0.12)',
                raised: '0 2px 12px 0 rgb(0 0 0 / 0.15)',
                overlay: '0 20px 40px -12px rgb(28 25 23 / 0.25)',
                bar: '0 1px 2px 0 rgb(0 0 0 / 0.12)',
            },

            borderRadius: {
                card: '0.5rem',
            },

            spacing: {
                // The height of the mobile bottom tab bar. One token, so the
                // bar and the padding that clears it cannot drift apart.
                'bottom-bar': '3.25rem',
            },

            maxWidth: {
                // The composer is one column and should not get wider than
                // a readable form.
                composer: '42rem',
            },

            zIndex: {
                bar: '30',
                sheet: '40',
                lightbox: '45',
                modal: '50',
            },
        },
    },

    // The forms plugin normally injects base rules for every input on the
    // page, which fight our own input styling. With the class strategy it
    // applies nothing at all, because no call site uses `form-input`.
    plugins: [forms({ strategy: 'class' })],
};
