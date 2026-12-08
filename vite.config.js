import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/pages/discover.css',
                'resources/js/discover.js',
                'resources/css/pages/share.css',
                'resources/js/pages/share.js',
            ],
            refresh: true,
        }),
    ],
});
