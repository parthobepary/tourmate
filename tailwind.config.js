import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // The brand scale is complete on purpose. Tailwind drops a
                // class whose colour key does not exist, silently, so a
                // three-stop palette would let `hover:bg-brand-700` vanish
                // without a warning.
                brand: {
                    50: '#FFF7ED',
                    100: '#FFEDD5',
                    200: '#FED7AA',
                    300: '#FDBA74',
                    400: '#FB923C',
                    500: '#F97316',
                    600: '#EA580C',
                    700: '#C2410C',
                    800: '#9A3412',
                    900: '#7C2D12',
                },

                surface: {
                    page: '#FAFAF9',
                    card: '#FFFFFF',
                    sunken: '#F5F5F4',
                },

                line: {
                    DEFAULT: '#E7E5E4',
                    strong: '#D6D3D1',
                },

                ink: {
                    DEFAULT: '#1C1917',
                    muted: '#57534E',
                    faint: '#A8A29E',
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
            },

            boxShadow: {
                card: '0 1px 2px 0 rgb(28 25 23 / 0.04)',
                raised: '0 2px 8px -2px rgb(28 25 23 / 0.10), 0 1px 2px 0 rgb(28 25 23 / 0.04)',
                overlay: '0 20px 40px -12px rgb(28 25 23 / 0.25)',
                bar: '0 -1px 0 0 rgb(231 229 228 / 0.9), 0 -4px 16px -8px rgb(28 25 23 / 0.12)',
            },

            borderRadius: {
                card: '0.875rem',
            },

            spacing: {
                // The height of the mobile bottom tab bar. One token, so the
                // bar and the padding that clears it cannot drift apart.
                'bottom-bar': '4rem',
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
