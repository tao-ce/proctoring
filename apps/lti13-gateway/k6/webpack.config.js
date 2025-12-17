// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { webpackConfig } from 'tao-k6-core';
import path from 'path';
import glob from 'glob';

const rootPath = path.resolve();
const entries = glob.sync(rootPath + '/src/tests/**/*.js');

export default webpackConfig(rootPath, entries);
