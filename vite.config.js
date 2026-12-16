import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/ui.js', 'resources/js/tracker.js', 'resources/js/inspector.js', 'resources/js/qr-sheet.js', 'resources/js/fares.js', 'resources/js/route-map.js', 'resources/js/scroll-road.js', 'resources/js/home.js', 'resources/js/gps-tracker.js', 'resources/js/lost.js', 'resources/js/admin-updates.js'],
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
