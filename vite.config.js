import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

const theme = process.env.THEME ?? 'app/default';
const [area, name] = theme.split('/');

if (! area || ! name) {
    throw new Error('THEME must be set to "<area>/<name>" (example: app/default).');
}

const themeRoot = `resources/themes/${area}/${name}`;
const buildDirectory = `build/themes/${area}/${name}`;

/** @type {string[]} */
const inputs = [
    `${themeRoot}/assets/js/app.js`,
    'resources/themes/shared/js/highcharts.js',
    'resources/themes/shared/js/image-editor.js',
];

if (area === 'app' && name === 'default') {
    inputs.push(`${themeRoot}/assets/css/landing-preview.css`);
}

export default defineConfig({
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/highcharts')) {
                        return 'highcharts';
                    }

                    if (id.includes('image-editor')) {
                        return 'image-editor';
                    }
                },
            },
        },
    },
    plugins: [
        tailwindcss(),
        laravel({
            input: inputs,
            publicDirectory: 'public',
            buildDirectory,
            refresh: [
                `${themeRoot}/resources/views/**`,
                'resources/themes/shared/**',
                'resources/views/**',
                'modules/**/Resources/views/**',
            ],
        }),
    ],
});