import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/assets/sass/app.scss', 'resources/assets/js/main.js'],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            // bootstrap-sass 3 can only be loaded with @import, and emits its own deprecation warnings
            scss: { quietDeps: true, silenceDeprecations: ['import'] },
        },
    },
});
