// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import env from '@/config/env';
import { get } from 'svelte/store';
import { accessToken as accessTokenStore } from '@/store/accessToken';

// mock environment variables module with a jest mock function for test-custom implementation
jest.mock('@/config/env', () => ({
    __esModule: true,
    default: jest.fn()
}));

let setAccessToken;

beforeEach(() => {
    jest.restoreAllMocks(); // to restore mocked window to its original value
    jest.isolateModules(() => {
        // to reset state of accessToken module and avoid its internal variable to preserve state between tests
        const myModule = require('./accessToken');
        setAccessToken = myModule.setAccessToken;
    });
    sessionStorage.clear();
    accessTokenStore.set(null);
});

describe('setAccessToken', () => {
    const jwtInLocal =
        'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJjb250ZXh0SWQiOjEzMzd9.QRqWaV1Y9Qy5-i-7eJD8BaxoSU3JHg4Qb1Pjs1zHAvI';

    it('sets accessToken if present in sessionStorage', async () => {
        sessionStorage.setItem('accessToken', jwtInLocal);

        const jwt = await setAccessToken();

        // returns correct JWT
        expect(jwt).toBe(jwtInLocal);
        // JWT is saved on sessionStorage
        expect(sessionStorage.getItem('accessToken')).toBe(jwt);
        // JWT is saved on accessTokenStore
        expect(get(accessTokenStore)).toBe(jwt);
    });

    it('sets accessToken from window.env when not in sessionStorage and we are on local environment', async () => {
        env.mockImplementation(variableName => {
            const environmentConfig = {
                NODE_ENV: 'local',
                JWT_TOKEN: jwtInLocal
            };
            return environmentConfig[variableName];
        });

        const jwt = await setAccessToken();

        // returns correct JWT
        expect(jwt).toBe(jwtInLocal);
        // JWT is saved on sessionStorage
        expect(sessionStorage.getItem('accessToken')).toBe(jwt);
        // JWT is saved on accessTokenStore
        expect(get(accessTokenStore)).toBe(jwt);
    });

    it('sets null when not in sessionStorage and we are not on local environment', async () => {
        env.mockImplementation(variableName => {
            const environmentConfig = {
                NODE_ENV: 'development'
            };
            return environmentConfig[variableName];
        });

        const jwt = await setAccessToken();

        expect(jwt).toBeNull();
        expect(sessionStorage.getItem('accessToken')).toBeNull();
        expect(get(accessTokenStore)).toBeNull();
    });
});
