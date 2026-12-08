import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath } from 'node:url';

// Tema panel admin Filament 5 memakai Tailwind v4; situs pelanggan (vite.config.js) tetap Tailwind v3
// agar jalan di Safari lama. Output terpisah di public/build-admin supaya manifest tidak saling timpa.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/filament/admin/theme.css'],
            buildDirectory: 'build-admin',
            hotFile: 'public/hot-admin',
        }),
        tailwindcss(),
    ],
    css: { postcss: { plugins: [] } },
    resolve: {
        // `@import 'tailwindcss'` di tema Filament harus ke v4 (terpasang bersarang), bukan v3 di level atas.
        alias: [{
            find: /^tailwindcss$/,
            replacement: fileURLToPath(new URL('./node_modules/@tailwindcss/vite/node_modules/tailwindcss/index.css', import.meta.url)),
        }],
    },
});
