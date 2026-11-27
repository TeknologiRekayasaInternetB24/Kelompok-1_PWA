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
                    950: '#0A140E',
                    900: '#12261A',
                    800: '#1B3D29',
                    700: '#255238',
                    600: '#2F6B49',
                    500: '#3E8A5E',
                    400: '#62A67F',
                    300: '#93C4A8',
                    200: '#C2DDCD',
                    100: '#E3EFE7',
                    cream: '#F7F4EA',
                },
            },
            fontFamily: {
                sans: ['Inter', 'Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
        },
    },
    plugins: [
        require('@tailwindcss/forms'),
    ],
};
