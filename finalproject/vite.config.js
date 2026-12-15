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

                // Admin CSS
                'resources/css/admin/dashboard.css',

                // Admin JavaScript
                'resources/js/admin/auth.js',
                'resources/js/admin/layout.js',
                'resources/js/admin/dashboard.js',
                'resources/js/admin/users.js',
                'resources/js/admin/creature-reports.js',
                'resources/js/admin/bite-reports.js',
                'resources/js/admin/species.js',
                'resources/js/admin/species-categories.js',
                'resources/js/admin/species-articles.js',
                'resources/js/admin/donations.js',
                'resources/js/admin/contact-messages.js',
                'resources/js/admin/product-categories.js',
                'resources/js/admin/products.js',
                'resources/js/admin/orders.js',
                'resources/js/admin/payments.js',
                'resources/js/admin/store-dashboard.js',

                 // User CSS 
                'resources/css/user/app.css',
                'resources/css/user/home.css',
                'resources/css/user/encyclopedia.css',
                'resources/css/user/identification.css',
                'resources/css/user/chatbot.css',
                'resources/css/user/reports.css',
                'resources/css/user/donations.css',


                // User JavaScript
                'resources/js/user/layout.js',
                'resources/js/user/store/index.js',
                'resources/js/user/store/show.js',
                'resources/js/user/store/cart.js',
                'resources/js/user/store/checkout.js',
                'resources/js/user/store/orders.js',
                'resources/js/user/store/order-details.js',
                'resources/js/user/auth.js',
                'resources/js/user/home.js',
                'resources/js/user/encyclopedia/index.js',
                'resources/js/user/encyclopedia/show.js',
                'resources/js/user/identification.js',
                'resources/js/user/reports/index.js',
                'resources/js/user/reports/creature.js',
                'resources/js/user/reports/bite.js',
                'resources/js/user/reports/history.js',
                'resources/js/user/reports/show.js',
                'resources/js/user/donations/index.js',
                'resources/js/user/donations/history.js',


            ],

            refresh: true,

        }),

        tailwindcss(),

    ],

});