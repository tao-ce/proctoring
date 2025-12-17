// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import {
    onGoingAcs as onGoingAcsStore,
    resolvedAcs as resolvedAcsStore,
    rejectedAcs as rejectedAcsStore,
    add as addAcs,
    resolve as resolveAcs,
    onGoingAcs
} from './acs';
import { get } from 'svelte/store';
// to spy on named exports, import from original file
import * as nc from '@oat-sa-private/ui-components/notificationContainer/NotificationContainer.svelte';

let mockedAcs = [
    {
        delivery_execution_id: 'dx0',
        userName: 'Violet Oswald',
        sub: '0',
        action: 'report',
        incident_time: '2021-06-23T15:35:49.766Z',
        reason_code: '30010',
        reason_msg: 'foo'
    },
    {
        delivery_execution_id: 'dx1',
        userName: 'Violet Oswald',
        sub: '0',
        action: 'report',
        incident_time: '2021-06-23T15:35:49.766Z',
        reason_code: '30010',
        reason_msg: 'foo'
    }
];

beforeEach(() => {
    onGoingAcsStore.set([]);
    resolvedAcsStore.set([]);
    rejectedAcsStore.set([]);
});

describe('ACS store management', () => {
    it('Adds ACS to onGoingAcs store', () => {
        expect(get(onGoingAcs)).toHaveLength(0);

        addAcs(mockedAcs);

        expect(get(onGoingAcs)).toHaveLength(2);

        expect(get(onGoingAcs)).toEqual(mockedAcs);
    });

    it('Removes ACS from onGoingAcs store and adds it to resolvedAcs store', () => {
        addAcs(mockedAcs);

        expect(get(onGoingAcsStore)).toHaveLength(2);

        // resolve only first ACS
        resolveAcs({ dx0: { success: true } });

        // resolved ACS is on resolvedAcs store, unresolved remains on onGoingAcs store
        expect(get(onGoingAcsStore)).toEqual([mockedAcs[1]]);
        expect(get(resolvedAcsStore)).toEqual([mockedAcs[0]]);
    });

    it('correctly divides resolved and failed ACS', () => {
        addAcs(mockedAcs);

        // resolve both ACS with different value
        resolveAcs({ dx0: { success: true }, dx1: { success: false } });

        // resolved ACS is on resolvedAcs store, unresolved remains on onGoingAcs store
        expect(get(onGoingAcsStore)).toHaveLength(0);
        expect(get(resolvedAcsStore)).toHaveLength(1);
        expect(get(rejectedAcsStore)).toHaveLength(1);
        expect(get(resolvedAcsStore)[0]).toEqual(mockedAcs[0]);
        expect(get(rejectedAcsStore)[0]).toEqual(mockedAcs[1]);
    });
});

describe('notification display on ACS resolution', () => {
    const showNotificationSpy = jest.spyOn(nc, 'showNotification');

    beforeEach(() => {
        nc.clearNotifications();
        jest.resetAllMocks();
    });

    it('correctly display single success notification', () => {
        expect(get(onGoingAcsStore)).toHaveLength(0);

        addAcs(mockedAcs);

        // resolve both ACS with different value
        resolveAcs({ dx0: { success: true } });
        expect(showNotificationSpy).toHaveBeenCalledWith(
            {
                data: {
                    acsData: [mockedAcs[0]],
                    closeCallback: null
                },
                hierarchy: 'success',
                closeable: true,
                closeButtonProps: {
                    icon: 'remove-16',
                    size: 'base-16',
                    ariaLabel: 'Close',
                    label: 'Close'
                },
                title: 'Report for test taker Violet Oswald succeeded'
            },
            'autoclose'
        );
    });

    it('correctly display single failure notification', () => {
        expect(get(onGoingAcsStore)).toHaveLength(0);

        addAcs(mockedAcs);

        // resolve both ACS with different value
        resolveAcs({ dx0: { success: false } });
        expect(showNotificationSpy).toHaveBeenCalledWith(
            {
                data: {
                    acsData: [mockedAcs[0]],
                    closeCallback: expect.any(Function)
                },
                hierarchy: 'alert',
                closeable: true,
                closeButtonProps: {
                    icon: 'arrow-right-16',
                    size: 'base-16',
                    ariaLabel: 'Details',
                    label: 'Details'
                },
                title: 'Report for test taker Violet Oswald failed'
            },
            'persistent'
        );
    });

    it('correctly display multiple success notifications', () => {
        expect(get(onGoingAcsStore)).toHaveLength(0);

        addAcs(mockedAcs);

        // resolve both ACS
        resolveAcs({ dx0: { success: true }, dx1: { success: true } });

        expect(showNotificationSpy).toHaveBeenCalledWith(
            {
                data: {
                    acsData: mockedAcs,
                    closeCallback: null
                },
                hierarchy: 'success',
                closeable: true,
                closeButtonProps: {
                    icon: 'remove-16',
                    size: 'base-16',
                    ariaLabel: 'Close',
                    label: 'Close'
                },
                title: 'Reporting test takers (2) succeeded'
            },
            'autoclose'
        );
    });

    it('correctly display multiple failed notifications', () => {
        expect(get(onGoingAcsStore)).toHaveLength(0);

        addAcs(mockedAcs);

        // resolve both ACS
        resolveAcs({ dx0: { success: false }, dx1: { success: false } });

        expect(showNotificationSpy).toHaveBeenCalledWith(
            {
                data: {
                    acsData: mockedAcs,
                    closeCallback: expect.any(Function)
                },
                hierarchy: 'alert',
                closeable: true,
                closeButtonProps: {
                    icon: 'arrow-right-16',
                    size: 'base-16',
                    ariaLabel: 'Details',
                    label: 'Details'
                },
                title: 'Reporting test takers (2) failed'
            },
            'persistent'
        );
    });
});
