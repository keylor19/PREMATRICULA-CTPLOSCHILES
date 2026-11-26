import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/*
 * Paleta institucional: azul marino del CTP Los Chiles (el mismo de la
 * portada, #003366 / #0059b3). Reemplaza al "blue" de Tailwind para que
 * todas las vistas que ya usan bg-blue-700, text-blue-600, etc. queden con
 * el color del colegio sin tener que tocarlas una por una. "brand" es un
 * alias para el código nuevo.
 */
const institucional = {
    50: '#f0f6fd',
    100: '#dfeafa',
    200: '#c0d6f4',
    300: '#91b9ec',
    400: '#5b94e0',
    500: '#3474d1',
    600: '#1f5bb5',
    700: '#0d4a9a',
    800: '#0b3c7d',
    900: '#0b2f61',
    950: '#071d3e',
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                blue: institucional,
                brand: institucional,
                // Gris azulado, más moderno que el gris neutro.
                gray: colors.slate,
            },
            borderRadius: {
                md: '0.5rem',
                lg: '0.75rem',
                xl: '1rem',
                '2xl': '1.25rem',
            },
            boxShadow: {
                sm: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)',
                DEFAULT: '0 2px 4px -1px rgb(15 23 42 / 0.06), 0 4px 10px -2px rgb(15 23 42 / 0.08)',
                md: '0 4px 8px -2px rgb(15 23 42 / 0.08), 0 8px 20px -4px rgb(15 23 42 / 0.10)',
                lg: '0 10px 25px -5px rgb(15 23 42 / 0.12), 0 8px 10px -6px rgb(15 23 42 / 0.08)',
            },
        },
    },

    plugins: [forms],
};
