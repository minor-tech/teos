// vite.config.js
import { readFileSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

/**
 * resources/design/tokens.json is the only place colour values live.
 * It is turned into Sass maps ($teos-scales, $teos-themes, $teos-browser) that every Sass file can use.
 */
function tokensAsSass() {
    const tokens = JSON.parse(readFileSync(new URL('./resources/design/tokens.json', import.meta.url), 'utf8'));
    const map = (object) =>
        '(' +
        Object.entries(object)
            .filter(([key]) => !key.startsWith('_'))
            .map(([key, value]) => `"${key}": ${typeof value === 'object' ? map(value) : value}`)
            .join(', ') +
        ')';

    return `$teos-scales: ${map(tokens.scales)};\n$teos-themes: ${map(tokens.themes)};\n$teos-browser: ${map(tokens.browser)};\n`;
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/sass/app.scss', 'resources/sass/public.scss', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                additionalData: tokensAsSass(),
                // Bootstrap 5.3's Sass still uses @import and global functions.
                silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'],
                quietDeps: true,
            },
        },
    },
    build: {
        rollupOptions: {
            output: {
                // Heavy libraries get their own cached files and load only on the pages that use them.
                manualChunks(id) {
                    if (id.includes('node_modules/three')) {
                        return 'three';
                    }
                    if (id.includes('node_modules/chart.js') || id.includes('node_modules/@kurkle')) {
                        return 'chart';
                    }
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
