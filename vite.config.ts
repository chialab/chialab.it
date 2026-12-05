import cssModulesPlugin from '@chialab/vite-plugin-css-modules';
import { defineConfig } from 'vite';
import { vitePhp } from './vendor/chialab/vite-cakephp/vite-plugin-php.js';

export default defineConfig({
    build: {
        outDir: './webroot/dist',
        minify: true,
        rolldownOptions: {
            output: {
                minify: true,
                comments: {
                    legal: true,
                    annotation: false,
                    jsdoc: false,
                },
            },
        },
    },
    optimizeDeps: {
        exclude: ['@chialab/dna-map'],
        include: [
            '@chialab/dna/jsx-runtime',
            '@chialab/dna-map-scroller > @chialab/dna-map > @chialab/dna-button',
            '@chialab/dna-map-scroller > @chialab/dna-map > @chialab/dna-i18n',
            '@chialab/dna-map-scroller > @chialab/dna-map > mapbox-gl',
        ],
    },
    server: {
        origin: 'http://localhost:5173',
        fs: {
            allow: ['.'],
        },
        cors: {
            origin: [
                /^https?:\/\/(?:[^:]+\.)?localhost(?::\d+)?$/,
                /\.test(?::\d+)?$/,
                /\.localhost\.bedita\.cloud(?::\d+)?$/,
                /([\w-]+\.)*local(?::\d+)?$/,
            ],
        },
    },
    plugins: [
        cssModulesPlugin({
            checkAttribute: false,
        }),
        vitePhp([
            {
                name: 'Chialab',
                outDir: './webroot/dist/chialab',
                publicPath: '/dist/chialab/',
                inputs: {
                    index: {
                        js: 'plugins/Chialab/resources/index.ts',
                        css: 'plugins/Chialab/resources/index.css',
                    },
                    exhibitions: {
                        js: 'plugins/Chialab/resources/exhibitions.ts',
                        css: 'plugins/Chialab/resources/exhibitions.css',
                    },
                },
            },
            {
                name: 'Illustratorium',
                outDir: './webroot/dist/illustratorium',
                publicPath: '/dist/illustratorium/',
                inputs: {
                    index: {
                        js: 'plugins/Illustratorium/resources/index.ts',
                        css: 'plugins/Illustratorium/resources/index.css',
                    },
                    // Exhibitions live in the Chialab plugin: reuse them, styled by this theme's tokens.
                    exhibitions: {
                        js: 'plugins/Chialab/resources/exhibitions.ts',
                        css: 'plugins/Chialab/resources/exhibitions.css',
                    },
                },
            },
            {
                name: 'Skua',
                outDir: './webroot/dist/skua',
                publicPath: '/dist/skua/',
                inputs: {
                    'index': {
                        js: 'plugins/Skua/resources/index.ts',
                        css: 'plugins/Skua/resources/index.css',
                    },
                    'mapscroller': {
                        js: 'plugins/Skua/resources/mapscroller.tsx',
                    },
                    'journey-page': {
                        css: 'plugins/Skua/resources/journey-page.css',
                    },
                    'tracking-page': {
                        css: 'plugins/Skua/resources/tracking-page.css',
                    },
                },
            },
        ]),
    ],
});
