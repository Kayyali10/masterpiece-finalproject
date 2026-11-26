import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                  // Main Application Assets
                  'resources/css/app.css',
                   'resources/js/app.js',

                     // Admin JavaScript Files
                    'resources/js/admin/auth.js',
                'resources/js/admin/dashboard.js',

                 // Admin JavaScript
                'resources/js/admin/auth.js',
                'resources/js/admin/layout.js',
                'resources/js/admin/dashboard.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
