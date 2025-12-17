// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import apiRequest from './apiRequest';
import * as request from 'tao-core-sdk/core/fetchRequest';
import * as accessTokenModule from '@/core/accessToken/accessToken';

// mock environment variables module so tests do no rely on environment-dependant variables
jest.mock('@/config/env', () => variableName => {
    const environmentConfig = {
    };
    return environmentConfig[variableName];
});

describe('API Request', () => {
    beforeEach(() => {
        jest.restoreAllMocks();
    });

    it('apiRequest calls fetchRequest (mocked from tao-core-sdk-fe) with the correct params', () => {
        const spy = jest.spyOn(request, 'default').mockImplementation(() => Promise.resolve());

        apiRequest('https://proctoring.com/init');

        expect(spy).toBeCalledWith(
            'https://proctoring.com/init',
            expect.objectContaining({
                jwtTokenHandler: {
                    getToken: expect.any(Function),
                    refreshToken: expect.any(Function)
                }
            })
        );
    });

    it('jwtTokenHandler contains a function that calls to setAccessToken', () => {
        let jwtTokenHandler = null;

        jest.spyOn(request, 'default').mockImplementation((url, options) => {
            jwtTokenHandler = options.jwtTokenHandler;
            return Promise.resolve();
        });
        const spy = jest.spyOn(accessTokenModule, 'setAccessToken').mockImplementation(() => {});

        apiRequest('https://proctoring.com/init');

        jwtTokenHandler.getToken();

        expect(spy).toHaveBeenCalled();
    });

    it('apiRequest returns fetchRequest response (mocked from tao-core-sdk-fe)  on success', () => {
        jest.spyOn(request, 'default').mockImplementation(() => Promise.resolve('fetchRequest worked'));

        expect(apiRequest('https://proctoring.com/init')).resolves.toBe('fetchRequest worked');
    });

    it('apiRequest rejects promise when fetchRequest (mocked from tao-core-sdk-fe) fails', () => {
        jest.spyOn(request, 'default').mockImplementation(() => Promise.reject('fetchRequest failed'));

        expect(apiRequest('https://proctoring.com/init')).rejects.toBe('fetchRequest failed');
    });
});
