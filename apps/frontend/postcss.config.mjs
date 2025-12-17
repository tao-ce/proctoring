// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import path from 'path';
import { fileURLToPath } from 'url';
import postcssImport from 'postcss-import';
import postcssNormalize from 'postcss-normalize';
import postcssMixins from 'postcss-mixins';
import postcssPresetEnv from 'postcss-preset-env';
import postcssGlobalNested from '@oat-sa/postcss-global-nested';
import cssnano from 'cssnano';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const plugins = [
    postcssImport(
        postcssNormalize().postcssImport()
    ),
    postcssMixins({
        mixinsDir: path.join(__dirname, 'node_modules', '@oat-sa-private', 'ui-identity', 'css', 'mixins')
    }),
    postcssPresetEnv({
        stage: 1,
        features: {
            'nesting-rules': {
                noIsPseudoSelector: true
            },
            'focus-within-pseudo-class': false,
            'focus-visible-pseudo-class': false,
            'custom-media-queries': {
                importFrom: [
                    path.join(__dirname, 'node_modules', '@oat-sa-private', 'ui-identity', 'css', 'abstracts', '_breakpoints.css')
                ]
            },
            'custom-properties': false,
            'overflow-wrap-property' : false,
            'logical-properties-and-values': false
        },
        insertAfter: {
            'nesting-rules': postcssGlobalNested
        }
    })
];

if (process.env.NODE_ENV === 'production') {
    plugins.push(cssnano());
}

export default {
    map: true,
    plugins
};
