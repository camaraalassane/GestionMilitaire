import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (!id.includes('node_modules')) {
                        return undefined;
                    }
                    if (id.includes('primevue') || id.includes('@primevue') || id.includes('@primeuix')) {
                        return 'vendor-primevue';
                    }
                    if (
                        id.includes('/vue/')
                        || id.includes('\\vue\\')
                        || id.includes('@inertiajs')
                        || id.includes('@vueuse')
                        || id.includes('axios')
                        || id.includes('lodash')
                    ) {
                        return 'vendor-vue';
                    }
                    return undefined;
                },
            },
        },
    },
});
