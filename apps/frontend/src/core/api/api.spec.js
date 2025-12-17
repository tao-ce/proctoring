// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { postAcs, postAuthorize, deleteDeliveryExecution } from './api';
import { activeGroup as activeGroupStore } from '@/store/navigation';
import * as request from 'tao-core-sdk/core/fetchRequest';
import { add as addToAcsStore, resolve as resolveAcs } from '@/store/acs';

jest.mock('@/store/acs', () => ({
    add: jest.fn(),
    resolve: jest.fn()
}));
const acsStore = require('@/store/acs');

// mock environment variables module so tests do no rely on environment-dependant variables
jest.mock('@/config/env', () => variableName => {
    const environmentConfig = {
        LTI_BACKEND_SERVICE: 'https://lti-be.com'
    };
    return environmentConfig[variableName];
});

beforeEach(() => {
    beforeEach(() => {
        jest.restoreAllMocks();
        activeGroupStore.set();
    });
});

describe('postAcs', () => {
    let acsData;

    beforeEach(() => {
        acsData = [
            {
                delivery_execution_id: '0',
                userName: 'Violet Oswald',
                sub: '0',
                action: 'report',
                incident_time: '2021-06-23T18:19:42.089Z',
                reason_code: '20020',
                reason_msg: 'foo'
            }
        ];
    });

    it('Request with expected data', async () => {
        const spy = jest.spyOn(request, 'default').mockImplementation(() => Promise.resolve('resolved-acs-mock'));

        await postAcs(acsData);

        // ACS store was asked to save sent acsData
        expect(acsStore.add).toHaveBeenCalledWith(acsData);

        // ACS store was asked to resolve ACS status with request response
        expect(acsStore.resolve).toHaveBeenCalledWith('resolved-acs-mock');

        // request body contains ACS
        const sentData = spy.mock.calls[0][1].body;
        expect(sentData.get('0[delivery_execution_id]')).toBe('0');
        expect(sentData.get('0[userName]')).toBe('Violet Oswald');
        expect(sentData.get('0[sub]')).toBe('0');
        expect(sentData.get('0[action]')).toBe('report');
        expect(sentData.get('0[incident_time]')).toBe('2021-06-23T18:19:42.089Z');
        expect(sentData.get('0[reason_code]')).toBe('20020');
        expect(sentData.get('0[reason_msg]')).toBe('foo');

        // check request URL and method
        expect(spy).toBeCalledWith(
            'https://lti-be.com/api/v1/actions/acs',
            expect.objectContaining({
                jwtTokenHandler: {
                    getToken: expect.any(Function),
                    refreshToken: expect.any(Function)
                },
                method: 'POST'
            })
        );
    });
});

describe('postAuthorize', () => {
    let acsData;

    beforeEach(() => {
        acsData = [
            {
                delivery_execution_id: '3',
                userName: 'Violet Oswald',
                sub: '0',
                action: 'authorize',
                incident_time: '2021-06-23T18:19:42.089Z'
            },
            {
                delivery_execution_id: '7',
                userName: 'Oswald Violet',
                sub: '1',
                action: 'authorize',
                incident_time: '2021-06-23T18:19:42.089Z'
            }
        ];
    });

    it('Request with expected data', async () => {
        const spy = jest.spyOn(request, 'default').mockImplementation(() => Promise.resolve('resolved-acs-mock'));

        await postAuthorize(acsData);

        // ACS store was asked to save sent acsData
        expect(acsStore.add).toHaveBeenCalledWith(acsData);

        // ACS store was asked to resolve ACS status with request response
        expect(acsStore.resolve).toHaveBeenCalledWith('resolved-acs-mock');

        // request body contains stringified ids list
        const sentData = spy.mock.calls[0][1].body;
        expect(sentData).toBe('{"assessmentIds":["3","7"]}');

        // check request URL and method
        expect(spy).toBeCalledWith(
            'https://lti-be.com/api/v1/assessments/authorize',
            expect.objectContaining({
                jwtTokenHandler: {
                    getToken: expect.any(Function),
                    refreshToken: expect.any(Function)
                },
                method: 'POST'
            })
        );
    });
});

describe('deleteDeliveryExecution', () => {
    const actions = [
        { delivery_execution_id: '123', success: false },
        { delivery_execution_id: '456', success: false }
    ];

    it('should call addToAcsStore with actions', async () => {
        await deleteDeliveryExecution(actions);
        expect(addToAcsStore).toHaveBeenCalledWith(actions);
    });

    it('should send DELETE requests and update success status', async () => {
        const spy = jest
            .spyOn(request, 'default')
            .mockImplementation(() => Promise.resolve('resolved-delivery-execution-mock'));
        await deleteDeliveryExecution(actions);
        expect(spy).toBeCalledWith(
            expect.stringContaining('https://lti-be.com/api/v1/delivery-executions'),
            expect.objectContaining({ method: 'DELETE' })
        );

        actions.forEach(action => {
            expect(action.success).toBe(true);
        });
    });

    it('should handle request failure and set success to false', async () => {
        jest.spyOn(request, 'default').mockImplementation(() => Promise.reject('Request failed'));

        await deleteDeliveryExecution(actions);
        actions.forEach(action => {
            expect(action.success).toBe(false);
        });
    });

    it('should call resolveAcs with correct object structure', async () => {
        await deleteDeliveryExecution(actions);
        const expectedObject = {
            123: actions[0],
            456: actions[1]
        };
        expect(resolveAcs).toHaveBeenCalledWith(expectedObject);
    });
});
