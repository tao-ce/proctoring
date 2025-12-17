// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import svelte from 'rollup-plugin-svelte';
import resolve from '@rollup/plugin-node-resolve';
import babel from '@rollup/plugin-babel';
import cleaner from 'rollup-plugin-cleaner';
import postcss from 'rollup-plugin-postcss';
import copy from 'rollup-plugin-copy';
import alias from '@rollup/plugin-alias';
import path from 'path';
import commonjs from '@rollup/plugin-commonjs';
import json from '@rollup/plugin-json';
import i18n from '@oat-sa/tao-i18n-tools/src/rollup/i18n';
import po2i18n from '@oat-sa/tao-i18n-tools/src/rollup/po2i18n';
import dynamicImportVariables from 'rollup-plugin-dynamic-import-variables';
import svg from 'rollup-plugin-svg';
import visualizer from 'rollup-plugin-visualizer';
import svelteConfig from './svelte.config.js';
import postCssConfig from './postcss.config.mjs';
import { terser } from 'rollup-plugin-terser';
import del from 'rollup-plugin-delete';

import dotenv from 'dotenv';

dotenv.config();
const buildReport = process.env.BUILDREPORT;
const extractTranslationKeys = process.env.EXTRACT_TRANSLATION_KEYS;

const prod = process.env.NODE_ENV === 'production';
const srcDir = path.resolve(__dirname, 'src');
const distDir = path.resolve(__dirname, 'dist');
const nodeModulesDir = path.resolve(__dirname, 'node_modules');

export default {
    input: path.join(srcDir, 'index.js'),
    inlineDynamicImports: true,
    output: {
        name: 'proctoring',
        format: 'es',
        dir: distDir,
        entryFileNames: 'bundle.js',
        chunkFileNames: 'chunks/chunk-[name].js',
        inlineDynamicImports: false,
        sourcemap: true,
        manualChunks(id) {
            // Goal is to create some chunks for lazy loading, but eliminate unnecessary chunks.

            // A separate chunk for every messages.json
            const langMatch = /locale\/(.+)\/messages/.exec(id);
            if (langMatch) {
                const language = langMatch[1] || 'unknown';
                return `messages-${language}`;
            }

            // A separate chunk for every moment locale
            const momentLocaleMatch = /moment\/locale\/(.+)\.js/.exec(id);
            if (momentLocaleMatch) {
                const language = momentLocaleMatch[1] || 'unknown';
                return `moment-${language}`;
            }

            // A separate chunk for every flatpickr locale (via DateTimePicker)
            const flatpickrMatch = /flatpickr\/.+\/l10n\/(.+)\.js/.exec(id);
            if (flatpickrMatch) {
                const language = flatpickrMatch[1] || 'unknown';
                return `flatpickr-${language}`;
            }

            // Don't chunk top-level dynamic imports (routingTable entries)
            if (!id.match(/node_modules/) || id.match(/@oat-sa/)) {
                return 'default';
            }

            // Anything else here (dynamic imports we want to lazy load) will be chunked automatically
        }
    },
    preserveEntrySignatures: false,
    context: 'window',
    plugins: [
        extractTranslationKeys &&
            i18n({
                exclude: ['**/node_modules/**'],
                // include: ['**/node_modules/@oat-sa-private/*/!(node_modules)/**'],  //includes all live-design-system keys, even unused ones
                include: ['**/node_modules/@oat-sa-private/ui-core/!(node_modules)/**'], //includes humanizeDurationVisual/humanizeDurationSpeakable
                output: path.join(srcDir, 'locale', 'messages.pot')
            }),
        po2i18n({
            exclude: ['**/node_modules/**']
        }),
        del({
            targets: [path.join(distDir, '*.js*'), path.join(distDir, 'chunks', '*.js*')]
        }),
        svg(),
        svelte(svelteConfig),
        postcss(postCssConfig),
        json({
            namedExports: false
        }),
        dynamicImportVariables(),
        alias({
            resolve: ['.svelte', '.js', '.css'],
            entries: [
                {
                    find: '@',
                    replacement: srcDir
                },
                {
                    // required to bundle imports declared on tao-core-sdk
                    find: 'core',
                    replacement: path.resolve(nodeModulesDir, '@oat-sa', 'tao-core-sdk', 'src', 'core')
                },
                {
                    // required to bundle imports declared on tao-core-sdk
                    find: 'util',
                    replacement: path.resolve(nodeModulesDir, '@oat-sa', 'tao-core-sdk', 'src', 'util')
                },
                {
                    find: 'tao-core-sdk',
                    replacement: path.resolve(nodeModulesDir, '@oat-sa', 'tao-core-sdk', 'src')
                },
                // the following aliases are to keep big unused libraries out of the bundle
                {
                    find: '@oat-sa/tao-calculator',
                    replacement: path.resolve(srcDir, 'mocks', '@oat-sa', 'tao-calculator.js') // saves 50KB min+gzipped
                },
                {
                    find: '@shopify/draggable',
                    replacement: path.resolve(srcDir, 'mocks', '@shopify', 'draggable.js') // saves 30KB min+gzipped,
                },
                {
                    find: /.\/ckeditor.js$/,
                    replacement: path.join(srcDir, 'mocks', 'module.js')
                }
            ]
        }),
        resolve({
            browser: true, // necessary to avoid 'fs' etc to be imported in bundle
            exportConditions: ['svelte'],
            extensions: ['.svelte', '.js', '.css'],
            preferBuiltins: false,
            dedupe: ['svelte', '@oat-sa-private/ui-core', 'lodash']
        }),
        commonjs(),
        babel({
            babelHelpers: 'bundled',
            extensions: ['.js', '.mjs', '.html', '.svelte']
        }),
        cleaner({
            targets: [`${distDir}/*`]
        }),
        copy({
            targets: [
                {
                    src: path
                        .resolve(nodeModulesDir, '@oat-sa-private', 'ui-identity', 'dist', 'fonts')
                        .replace(/\\/g, '/'),
                    dest: distDir
                },
                {
                    src: 'src/index.html',
                    dest: distDir
                }
            ]
        }),
        buildReport &&
            visualizer({
                open: true,
                gzipSize: true,
                filename: 'stats.html'
            }),
        prod && terser()
    ],
    onwarn(warning, next) {
        // keep original warning handler
        next(warning);
    }
};
