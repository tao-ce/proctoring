// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import pauseControllerFactory from './pause.js';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions';

const interaction = {
    user: {
        name: 'Zelda'
    },
    deliveryExecution: {
        startTs: '2020-11-26T10:10:17',
        id: 'inProgress-id',
        status: 'interacting'
    },
    positionLabel: 'Part 2',
    progressPercentage: 99
};

beforeEach(() => {
    selectedInteractionsStore.set([interaction]);
});

describe('pause component mounting', () => {
    it('mounts pause component on start method', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend pause controller with page methods, required by router
        const module = pauseControllerFactory();

        // mount pause component
        await module.start();

        // check that module.component constains a pause component instance
        expect(module.component.constructor.name).toBe('Pause');
    });
    it('Redirects to init page when selectedInteractionStore does not contain a valid interaction', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend pause controller with page methods, required by router
        const module = pauseControllerFactory();

        // init interactionsStore, but selectedInteractionStore remains undefined
        selectedInteractionsStore.set([]);

        // mock router.redirect to check calls

        module.router.redirect = jest.fn();
        // mount pause component
        await module.start();

        // check redirection to home
        expect(module.router.redirect).toHaveBeenCalledWith('/');
    });
});
