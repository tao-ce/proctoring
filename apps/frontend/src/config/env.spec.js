// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import env from './env';

it('returns environment variables from window.env', () => {
    global.window.env = {
        NODE_ENV: 'local'
    };

    expect(env('NODE_ENV')).toBe('local');

    delete global.window.env;
});

it('returns undefined if window.env does not exist', () => {
    expect(env('NODE_ENV')).toBeUndefined();
});
