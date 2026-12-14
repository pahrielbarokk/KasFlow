import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Daftarkan aset CSS/JavaScript aplikasi agar Vite dapat membangun dan menyegarkannya.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/kasir.css', 'resources/js/kasir.js'],
            refresh: true,
        }),
    ],
});
