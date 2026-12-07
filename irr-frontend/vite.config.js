import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

// Frontend (Vue + Inertia) dibangun ke folder public milik backend,
// karena halaman Inertia disajikan oleh Laravel.
export default defineConfig({
    plugins: [
        laravel({
            input: 'src/app.js',
            publicDirectory: '../irr-backend/public',
            refresh: ['../irr-backend/resources/views/**'],
        }),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
    ],
});
