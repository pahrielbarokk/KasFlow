import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/kasir.css', 'resources/js/kasir.js'],
            refresh: true,
        }),
    ],
});
