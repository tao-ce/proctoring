// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import recoverableErrorsManager from './recoverableErrorsManager.js';
import { recoverableErrors as errorKeys } from '../utils/consts.js';

jest.mock('@/store/recoverableErrors', () => ({
    update: jest.fn(),
    reset: jest.fn()
}));
const recoverableErrorsStore = require('@/store/recoverableErrors');
jest.mock('@/core/webSocket/webSocketHandler', () => ({
    initWebSocket: jest.fn()
}));

beforeEach(() => {
    // estore every mock
    recoverableErrorsStore.update.mockClear();
    jest.useRealTimers();
});

describe('online/offline events', () => {
    it('sets offline mode when offline event is received', () => {
        jest.useFakeTimers();
        window.dispatchEvent(new Event('offline'));
        // initial ribbon is set
        expect(recoverableErrorsStore.update).nthCalledWith(1, errorKeys.internetConnection, {
            status: true,
            retrying: true
        });
        // timeout function created
        expect(recoverableErrorsManager.noConnectionTimeout).toBeNumber();

        // run timer to exec callback
        jest.runAllTimers();

        // check ribbon with failure resolution message
        expect(recoverableErrorsStore.update).nthCalledWith(2, errorKeys.internetConnection, {
            status: true,
            retrying: false
        });
    });
    it('sets online mode when online event is received', () => {
        window.dispatchEvent(new Event('offline'));
        // initial ribbon is set
        expect(recoverableErrorsStore.update).nthCalledWith(1, errorKeys.internetConnection, {
            status: true,
            retrying: true
        });

        // set online mode back
        window.dispatchEvent(new Event('online'));

        // ribbon is updated with resolution status
        expect(recoverableErrorsStore.update).nthCalledWith(2, errorKeys.internetConnection, {
            status: false,
            retrying: false
        });
    });
});

describe('error handling', () => {
    it('sets multiple errors', () => {
        recoverableErrorsManager.handleErrors([errorKeys.websocket, errorKeys.nrps], 1);

        // multi error ribbon is set
        expect(recoverableErrorsStore.update).nthCalledWith(1, [errorKeys.websocket, errorKeys.nrps], {
            status: true,
            retrying: false
        });
    });
});
