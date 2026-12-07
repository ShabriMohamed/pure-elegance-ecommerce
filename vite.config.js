import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/storefront.css',
                'resources/css/home.css',
                'resources/js/app.js',
                'resources/js/home.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        // Files that are briefly locked on Windows (compiled views, images being copied in) crash Vite's watcher with EBUSY.
        watch: { ignored: ['**/storage/**', '**/vendor/**', '**/public/images/**', '**/public/storage/**'] },
    },
});
