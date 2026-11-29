import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
                colors: {
                    gpl: {
                        green: '#46AD75',
                        darkgreen: '#243824',
                        dark: '#22392A',
                        olive: '#85A25E',
                        yellow: '#FFD966',
                        orange: '#FF9A4D',
                        cream: '#FDFBF0',
                        grey: '#373737',
                    },
                },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                hand: ['"Lazy Dog"', 'cursive'],
                body: ['Fredoka', 'sans-serif'],
            },
        },
    },

    plugins: [forms],
};
