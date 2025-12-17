// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import path from 'path';
import resolve from '@rollup/plugin-node-resolve';
import svelte from 'rollup-plugin-svelte';
import babel from '@rollup/plugin-babel';
import json from '@rollup/plugin-json';
import postcss from 'rollup-plugin-postcss';
import commonJs from '@rollup/plugin-commonjs';
import dynamicImportVariables from '@rollup/plugin-dynamic-import-vars';
import { terser } from 'rollup-plugin-terser';
import svg from 'rollup-plugin-svg';
import visualizer from 'rollup-plugin-visualizer';
import copy from 'rollup-plugin-copy';
import alias from '@rollup/plugin-alias';
import i18n from '@oat-sa/tao-i18n-tools/src/rollup/i18n';
import po2i18n from '@oat-sa/tao-i18n-tools/src/rollup/po2i18n';
import del from 'rollup-plugin-delete';

const srcDir = path.join(__dirname, 'src');
const outputDir = path.join(__dirname, 'dist');
const localeDir = path.join(srcDir, 'locale');
const nodeModulesDir = path.join(__dirname, 'node_modules');
const mockDir = path.join(__dirname, 'build');
const svelteConfig = require(path.join(__dirname, 'svelte.config.js'));
const postCssConfig = require(path.join(__dirname, 'postcss.config.js'));

const production = process.env.NODE_ENV === 'production';
const buildReport = process.env.BUILDREPORT;
const extractTranslationKeys = process.env.EXTRACT_TRANSLATION_KEYS;

export default {
    input: path.join(srcDir, 'index.js'),
    output: {
        dir: outputDir,
        format: 'es',
        entryFileNames: 'bundle.js',
        chunkFileNames: 'chunks/chunk-[name].js',
        manualChunks(id) {
            //give readable name to locale chunks
            const langMatch = /locale[/\\](.+)[/\\]messages\.po/.exec(id);
            if (langMatch) {
                const language = langMatch[1] || 'unknown';
                return `messages-${language}`;
            }
        },
        inlineDynamicImports: false,
        sourcemap: true
    },
    preserveEntrySignatures: false,
    watch: {
        clearScreen: false
    },
    plugins: [
        del({
            targets: `${path.relative(__dirname, outputDir)}/*`
        }),
        extractTranslationKeys &&
            i18n({
                exclude: ['**/node_modules/**'],
                include: ['./src/**/*'],
                output: path.join(localeDir, 'messages.pot')
            }),
        po2i18n({
            exclude: ['**/node_modules/**']
        }),
        alias({
            resolve: ['.js', '.json', '.tpl', '.css', '.svelte'],
            entries: [
                //to exclude unused live-design-system dependencies to reduce bundle size
                {
                    find: 'lodash',
                    replacement: path.join(mockDir, 'rollupMockLodash.js')
                },
                {
                    find: '@shopify/draggable',
                    replacement: path.join(mockDir, 'rollupMockDraggable.js')
                },
                {
                    find: /.\/ckeditor.js$/,
                    replacement: path.join(mockDir, 'module.js')
                }
            ]
        }),
        resolve({
            browser: true, // necessary to avoid 'fs' etc to be imported in bundle
            exportConditions: ['svelte'],
            extensions: ['.svelte', '.js', '.css', '.tpl'],
            dedupe: [
                'svelte',
                '@oat-sa-private/ui-core',
                '@oat-sa-private/ui-identity',
                '@oat-sa-private/ui-elements',
                '@oat-sa-private/ui-components'
            ]
        }),
        commonJs(),
        postcss(postCssConfig),
        svelte(svelteConfig),
        babel({
            rootMode: 'upward',
            extensions: ['.js', '.mjs', '.html', '.svelte'],
            exclude: /node_modules[/\\](?!(svelte|@oat-sa|@oat-sa-private)[/\\]).*/,
            babelHelpers: 'bundled'
        }),
        json({
            namedExports: false
        }),
        svg(),
        dynamicImportVariables(),
        production && terser(),
        buildReport &&
            visualizer({
                open: true,
                gzipSize: true,
                filename: 'stats.html'
            }),
        copy({
            targets: [
                {
                    src: path
                        .resolve(nodeModulesDir, '@oat-sa-private', 'ui-identity', 'dist', 'fonts')
                        .replace(/\\/g, '/'),
                    dest: outputDir
                },
                {
                    src: 'src/favicon.ico',
                    dest: outputDir
                }
            ]
        })
    ]
};
