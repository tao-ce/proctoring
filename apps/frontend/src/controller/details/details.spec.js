// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import detailsControllerFactory from './details';
import {
    interactions as interactionsStore,
    selectedInteractions as selectedInteractionsStore
} from '@/store/interactions';
import { accessToken as accessTokenStore } from '@/store/accessToken';
import { acsEventsStore } from '@/store/acsEvents';

jest.mock('@/store/acsEvents', () => ({
    acsEventsStore: {
        subscribe: jest.fn(callback => {
            callback({
                items: [],
                isLoading: false,
                error: null,
                hasLoaded: false
            });
            return () => {};
        }),
        set: jest.fn(),
        get: jest.fn(() => ({
            items: [],
            isLoading: false,
            error: null,
            hasLoaded: false
        })),
        reset: jest.fn(),
        loadAcsEvents: jest.fn()
    }
}));

jest.mock('moment', () => {
    const moment = jest.requireActual('moment');

    return { default: moment, __esModule: true };
});

let interactions = [];

beforeEach(() => {
    interactions = [
        {
            user: {
                name: 'in progress 2'
            },
            deliveryExecution: {
                startTs: '2020-11-26T10:10:17',
                id: 'foo'
            },
            positionLabel: 'Part 2',
            progressPercentage: 20
        }
    ];
    interactionsStore.set([]);
    selectedInteractionsStore.set([]);
    accessTokenStore.set(
        'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJodHRwczovL3B1cmwuaW1zZ2xvYmFsLm9yZy9zcGVjL2x0aS1ucnBzL2NsYWltL25hbWVzcm9sZXNlcnZpY2UiOiJmb28iLCJjb250ZXh0SWQiOjEzMzcsImh0dHBzOi8vcHVybC5pbXNnbG9iYWwub3JnL3NwZWMvbHRpL2NsYWltL2NvbnRleHQiOnsiaWQiOiIxMjMiLCJsYWJlbCI6IkNsYXNzcm9vbSBBIn0sImh0dHBzOi8vcHVybC5pbXNnbG9iYWwub3JnL3NwZWMvbHRpL2NsYWltL2N1c3RvbSI6eyJncm91cHMuYWxsQ29udGV4dHMiOlt7ImlkIjoiNDU2IiwibGFiZWwiOiJDbGFzc3Jvb20gQiJ9LHsiaWQiOiI3ODkiLCJsYWJlbCI6IkNsYXNzcm9vbSBDIn0seyJpZCI6ImlkLXVzZWQtYXMtbGFiZWwifV19fQ.ywl7Bet9nRu_E0yrHxeWD2O92YZOmlBTIDCnhLITa40'
    );
});

describe('Details component mounting', () => {
    it('mounts Details component on start method', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend Details controller with page methods, required by router
        const module = detailsControllerFactory();

        // init stores
        interactionsStore.set(interactions);
        selectedInteractionsStore.set([interactions[0]]);

        // mount Monitoring component
        await module.start();

        // check that module.component constains a Monitoring component instance
        expect(module.component.constructor.name).toBe('Details');
        expect(acsEventsStore.reset).toHaveBeenCalled();
        expect(acsEventsStore.loadAcsEvents).toHaveBeenCalledWith('foo');
    });
    it('Redirects to init page when selectedInteractionStore does not contain a valid interaction', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend Details controller with page methods, required by router
        const module = detailsControllerFactory();

        // init interactionsStore, but selectedInteractionStore remains undefined
        interactionsStore.set(interactions);

        // mock router.redirect to check calls

        module.router.redirect = jest.fn();
        // mount Monitoring component
        await module.start();

        // check redirection to home
        expect(module.router.redirect).toHaveBeenCalledWith('/');
        expect(acsEventsStore.reset).toHaveBeenCalled();
    });
    it('Redirects to init page when interactionsStore has no interactions', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend Details controller with page methods, required by router
        const module = detailsControllerFactory();

        // mock router.redirect to check calls
        module.router.redirect = jest.fn();

        // mount Monitoring component, interactionsStore was set to empty array on beforeEach hook
        await module.start();

        // check redirection to home
        expect(module.router.redirect).toHaveBeenCalledWith('/');
        expect(acsEventsStore.reset).toHaveBeenCalled();
    });
});
