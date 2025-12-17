// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { recoverableErrors, update, reset } from './recoverableErrors.js';
import { get } from 'svelte/store';
import { activeRibbon } from '@/store/ribbon';
// to spy on named exports, import from original file
import * as nc from '@oat-sa-private/ui-components/notificationContainer/NotificationContainer.svelte';

jest.mock('@/locale/dynamicKeys', () => ({
    __esModule: true,
    default: jest.fn(() => ({
        'errorToTest-error-solved': 'notification works'
    }))
}));

beforeEach(() => {
    recoverableErrors.set({
        errorToTest: {
            status: false,
            retrying: false
        }
    });
});

describe('RecoverableErrors store', () => {
    it('recoverableErrors is a writable store', () => {
        recoverableErrors.set('foo');
        expect(get(recoverableErrors)).toBe('foo');
    });

    it('Updates recoverable error', () => {
        // check initial state
        expect(get(recoverableErrors).errorToTest.status).toBeFalse();
        expect(get(recoverableErrors).errorToTest.retrying).toBeFalse();

        // update error
        update('errorToTest', {
            status: true,
            retrying: true
        });

        // check new state
        expect(get(recoverableErrors).errorToTest.status).toBeTrue();
        expect(get(recoverableErrors).errorToTest.retrying).toBeTrue();
    });

    it('When retrying and error are set to false, ribbon and notification works as expected', () => {
        activeRibbon.set = jest.fn();
        const showNotificationSpy = jest.spyOn(nc, 'showNotification');

        // set error and retrying
        update('errorToTest', {
            status: true,
            retrying: true
        });

        // finish retrying
        update('errorToTest', {
            status: true,
            retrying: false
        });

        // turn off error
        update('errorToTest', {
            status: false,
            retrying: true
        });

        // Ribbon is called three times with the expected arguments
        expect(activeRibbon.set).toHaveBeenNthCalledWith(1, 'errorToTest.detected');
        expect(activeRibbon.set).toHaveBeenNthCalledWith(2, 'errorToTest.failure');
        expect(activeRibbon.set).toHaveBeenNthCalledWith(3, '');

        // check notification
        expect(showNotificationSpy).toHaveBeenCalledWith({ message: 'notification works' });
    });

    it('All errors are reset', () => {
        // update error
        update('errorToTest', {
            status: true,
            retrying: true
        });

        // add new error
        update('secondError', {
            status: true,
            retrying: true
        });

        // check both errors are set to true
        expect(get(recoverableErrors).errorToTest.status).toBeTrue();
        expect(get(recoverableErrors).errorToTest.retrying).toBeTrue();
        expect(get(recoverableErrors).secondError.status).toBeTrue();
        expect(get(recoverableErrors).secondError.retrying).toBeTrue();

        // reset all errors
        reset();

        // check both errors are set to false
        expect(get(recoverableErrors).errorToTest.status).toBeFalse();
        expect(get(recoverableErrors).errorToTest.retrying).toBeFalse();
        expect(get(recoverableErrors).secondError.status).toBeFalse();
        expect(get(recoverableErrors).secondError.retrying).toBeFalse();
    });

    it('Only sent errors are reset', () => {
        // update error
        update('errorToTest', {
            status: true,
            retrying: true
        });

        // add new error
        update('secondError', {
            status: true,
            retrying: true
        });

        // check both errors are set to true
        expect(get(recoverableErrors).errorToTest.status).toBeTrue();
        expect(get(recoverableErrors).errorToTest.retrying).toBeTrue();
        expect(get(recoverableErrors).secondError.status).toBeTrue();
        expect(get(recoverableErrors).secondError.retrying).toBeTrue();

        // only reset secondError
        reset(['secondError']);

        // check errors have correct status
        expect(get(recoverableErrors).errorToTest.status).toBeTrue();
        expect(get(recoverableErrors).errorToTest.retrying).toBeTrue();
        expect(get(recoverableErrors).secondError.status).toBeFalse();
        expect(get(recoverableErrors).secondError.retrying).toBeFalse();
    });
});
