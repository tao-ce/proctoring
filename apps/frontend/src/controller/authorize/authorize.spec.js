// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

jest.mock('../../core/api/api.js', () => ({
    postAuthorize: jest.fn()
}));

import authorizeControllerFactory from './authorize.js';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions';
import { postAuthorize } from '../../core/api/api.js';

jest.mock('../../core/utils/interactions.js', () => ({
    interactionsToAcs: x => x
}));

/**
 * Svelte preprocessor imports flatpickr default function as expected but
 * unexpectedly Jest imports undefined from flatpickr dependency,
 * so we need to mock the imported modules and use them for testing.
 * Other solutions involve fixes on component itself to make
 * test work, which is not best approach
 */
jest.mock('flatpickr', () => {
    const flatpickr = jest.requireActual('flatpickr');

    return { default: flatpickr };
});

const interaction = {
    user: {
        name: 'Zelda'
    },
    deliveryExecution: {
        startTs: '2020-11-26T10:10:17',
        id: 'initial-id',
        status: 'initial'
    },
    positionLabel: 'Part 2',
    progressPercentage: 99
};

beforeEach(() => {
    selectedInteractionsStore.set([interaction]);
});

describe('authorize component mounting', () => {
    it('calls postAuthorize on start method', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend authorize controller with page methods, required by router
        const module = authorizeControllerFactory();

        // mock router.redirect to check calls
        module.router.redirect = jest.fn();

        // mount authorize component
        await module.start();

        expect(postAuthorize).toHaveBeenCalledWith([interaction]);

        // check redirection to home
        expect(module.router.redirect).toHaveBeenCalledWith('/');
    });

    it('Redirects to init page when selectedInteractionStore does not contain a valid interaction', async () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend authorize controller with page methods, required by router
        const module = authorizeControllerFactory();

        // init interactionsStore, but selectedInteractionStore remains undefined
        selectedInteractionsStore.set([]);

        // mock router.redirect to check calls
        module.router.redirect = jest.fn();

        // mount authorize component
        await module.start();

        // check redirection to home
        expect(module.router.redirect).toHaveBeenCalledWith('/');
    });
});
