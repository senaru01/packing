import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/packing.js', 'resources/js/delivery.js', 'resources/js/weighing.js'],
            refresh: true,
            // Font di-download saat build & disimpan di public/build (tidak butuh internet di PC produksi).
            fonts: [
                bunny('Montserrat', {
                    weights: [400, 500, 600, 700, 800, 900],
                    styles: ['normal', 'italic'],
                    preload: [{ weight: 400 }, { weight: 700 }, { weight: 900 }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
