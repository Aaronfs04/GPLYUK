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
                    cream: '#FCFAF1',
                    green: '#46AD75',
                    sage: '#849D61',
                    forest: '#243824',
                    charcoal: '#373737',
                    yellow: '#FFD96A',
                    orange: '#FF974C',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['"Lazy Dog"', '"Patrick Hand"', 'cursive'],
                fredoka: ['Fredoka', ...defaultTheme.fontFamily.sans],
                poppins: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
