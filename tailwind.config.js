import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['class', '[data-theme="dark"]'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Livewire/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                adzra: {
                    950: '#151A0F',
                    900: '#2F3A24',
                    800: '#3A4530',
                    700: '#4A5638',
                    600: '#5F6B47',
                    500: '#6E7C52',
                    400: '#89986D',
                    300: '#9CAB84',
                    200: '#C5D89D',
                    100: '#E6EBCD',
                    cream: '#F6F0D7',
                },
                accent: {
                    DEFAULT: '#A4532A',
                    hover: '#8A4422',
                    dark: '#D9895C',
                    'dark-hover': '#E6A57F',
                },
            },
            fontFamily: {
                sans: ['Nunito', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', 'Georgia', 'serif'],
                heading: ['Fraunces', 'Georgia', 'serif'],
            },
        },
    },
    plugins: [
        require('@tailwindcss/forms'),
    ],
};
