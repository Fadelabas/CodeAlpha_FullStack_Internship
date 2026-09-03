import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/admin.css', 'resources/css/cashier-polish.css', 'resources/css/order-ux.css', 'resources/css/client-orders.css', 'resources/js/app.js', 'resources/js/admin.js', 'resources/js/cashier-orders.js'],
            refresh: true,
        }),
    ],
});
