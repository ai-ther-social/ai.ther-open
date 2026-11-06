import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import i18n from 'laravel-vue-i18n/vite';
import { defineConfig } from 'vite';

export default defineConfig({
    server: {
        // The dev server binds inside Docker, but browsers must never receive
        // its non-routable 0.0.0.0 bind address through Laravel's hot file.
        origin: process.env.VITE_DEV_SERVER_URL ?? 'http://localhost:5173',
        // Laravel can be exposed on a different local port (8001 in the
        // preview container), so the module server must accept that origin.
        cors: true,
        hmr: {
            host: process.env.VITE_HMR_HOST ?? 'localhost',
        },
    },
    plugins: [
        laravel({
            input: ['resources/js/app.ts', 'resources/css/app.css'],
            ssr: 'resources/js/ssr.ts',
            assets: ['resources/changelog/**/*.png'],
            refresh: true,
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        i18n(),
    ],
});
