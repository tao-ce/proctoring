// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

jest.mock('../../core/acs/acs.js', () => ({
    postBulkAcs: jest.fn()
}));

import resumeControllerFactory from './resume.js';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions';
import { postBulkAcs } from '../../core/acs/acs.js';

const interaction = {
    user: {
        name: 'Zelda'
    },
    deliveryExecution: {
        startTs: '2020-11-26T10:10:17',
        id: 'paused-id',
        status: 'suspended'
    },
    positionLabel: 'Part 2',
    progressPercentage: 99
};

beforeEach(() => {
    selectedInteractionsStore.set([interaction]);
});

describe('resume component mounting', () => {
    it('calls postBulkAcs on start method', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend resume controller with page methods, required by router
        const module = resumeControllerFactory();

        // mock router.redirect to check calls
        module.router.redirect = jest.fn();

        // mount resume component
        await module.start();

        expect(postBulkAcs).toHaveBeenCalledWith('resume', [interaction]);

        // check redirection to home
        expect(module.router.redirect).toHaveBeenCalledWith('/');
    });

    it('Redirects to init page when selectedInteractionStore does not contain a valid interaction', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend resume controller with page methods, required by router
        const module = resumeControllerFactory();

        // init interactionsStore, but selectedInteractionStore remains undefined
        selectedInteractionsStore.set([]);

        // mock router.redirect to check calls
        module.router.redirect = jest.fn();

        // mount resume component
        await module.start();

        // check redirection to home
        expect(module.router.redirect).toHaveBeenCalledWith('/');
    });
});
