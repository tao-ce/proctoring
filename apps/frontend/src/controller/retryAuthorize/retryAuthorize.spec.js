// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import retryAuthorizeControllerFactory from './retryAuthorize.js';
import { retryingAcs } from '@/store/retryingAcs';
import { actionsList, routes } from '@/core/utils/consts';

jest.mock('moment', () => {
    const moment = jest.requireActual('moment');

    return { default: moment, __esModule: true };
});

jest.mock('moment/locale/ru', () => ({
    defineLocale: jest.fn(() => {})
}));

const mockedRetryingAcs = [
    {
        delivery_execution_id: 1,
        userName: 'Test user name',
        sub: 1,
        action: actionsList.resume,
        incident_time: new Date().toISOString()
    }
];

beforeEach(() => {
    retryingAcs.set(mockedRetryingAcs);
});

describe('RetryAuthorize component mounting', () => {
    it('mounts RetryAuthorize component on start method', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        const module = retryAuthorizeControllerFactory();
        await module.start();

        expect(module.component.constructor.name).toBe('RetryAuthorize');
    });

    it("redirects to initial page when retryingAcs store doesn't contain a valid interaction", async () => {
        document.body.innerHTML = '<div id="page"></div>';

        const module = retryAuthorizeControllerFactory();
        retryingAcs.set([]);
        module.router.redirect = jest.fn();
        await module.start();

        expect(module.router.redirect).toHaveBeenCalledWith(routes.home);
    });
});
